<?php

namespace App\Services;

use App\Support\SheetContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LegacyLoanMigrationService
{
    public function __construct(private LedgerService $ledgerService) {}

    /**
     * Count distinct customers that still have active credit transactions on
     * non-loan (`is_loan = false`) customer ledgers waiting to be split into loans.
     */
    public function pendingCustomerCount(): int
    {
        $sheetId = SheetContext::activeId();

        return (int) DB::table('ledgers')
            ->join('transactions', 'transactions.ledger_id', '=', 'ledgers.id')
            ->where('ledgers.sheet_id', $sheetId)
            ->where('ledgers.ledger_type', 'customer')
            ->where('ledgers.is_loan', false)
            ->where('ledgers.status', '!=', 'inactive')
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'credit')
            ->distinct()
            ->count('ledgers.customer_id');
    }

    /**
     * Convert active `credit` transactions on non-loan (`is_loan = false`) customer
     * ledgers into dedicated daily 100-day loan ledgers, allocating active
     * `payment`/`debit` reductions FIFO across each customer's open loans.
     *
     * Runs in chunked bulk queries so large imports & remote Postgres (Neon) stay fast,
     * and guarantees every customer's `current_balance` matches before vs after within 0.01.
     *
     * @param  array<int>|null  $onlyCustomerIds
     * @return array{migrated:int, skipped:int, failed:int, loans:int, splits:int}
     */
    public function migrate(?array $onlyCustomerIds = null, bool $dryRun = false): array
    {
        $stats = ['migrated' => 0, 'skipped' => 0, 'failed' => 0, 'loans' => 0, 'splits' => 0];

        $sheetId = SheetContext::activeId();

        $pendingCustIds = DB::table('ledgers')
            ->join('transactions', 'transactions.ledger_id', '=', 'ledgers.id')
            ->where('ledgers.sheet_id', $sheetId)
            ->where('ledgers.ledger_type', 'customer')
            ->where('ledgers.is_loan', false)
            ->where('ledgers.status', '!=', 'inactive')
            ->whereNotNull('ledgers.customer_id')
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'credit')
            ->when($onlyCustomerIds !== null, fn ($q) => $q->whereIn('ledgers.customer_id', $onlyCustomerIds ?: [0]))
            ->distinct()
            ->orderBy('ledgers.customer_id')
            ->pluck('ledgers.customer_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($pendingCustIds)) {
            return $stats;
        }

        // Process in batches of 150 customers to keep memory and SQL statements bounded.
        foreach (array_chunk($pendingCustIds, 150) as $custBatch) {
            $batchStats = $this->migrateBatch($custBatch, $dryRun);
            $stats['migrated'] += $batchStats['migrated'];
            $stats['skipped']  += $batchStats['skipped'];
            $stats['failed']   += $batchStats['failed'];
            $stats['loans']    += $batchStats['loans'];
            $stats['splits']   += $batchStats['splits'];
        }

        return $stats;
    }

    /**
     * @param  array<int>  $customerIds
     * @return array{migrated:int, skipped:int, failed:int, loans:int, splits:int}
     */
    private function migrateBatch(array $customerIds, bool $dryRun): array
    {
        $stats = ['migrated' => 0, 'skipped' => 0, 'failed' => 0, 'loans' => 0, 'splits' => 0];

        DB::beginTransaction();
        try {
            $now     = now()->toDateTimeString();
            $sheetId = SheetContext::activeId();

            $customers = DB::table('customers')
                ->whereIn('id', $customerIds)
                ->get(['id', 'name', 'current_balance'])
                ->keyBy('id');

            $nonLoanLedgers = DB::table('ledgers')
                ->whereIn('customer_id', $customerIds)
                ->where('ledger_type', 'customer')
                ->where('is_loan', false)
                ->where('status', '!=', 'inactive')
                ->orderBy('id')
                ->get(['id', 'customer_id'])
                ->groupBy('customer_id');

            $nonLoanLedgerIds = $nonLoanLedgers->flatten(1)->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (empty($nonLoanLedgerIds)) {
                DB::rollBack();
                $stats['skipped'] += count($customerIds);
                return $stats;
            }

            // Existing active loans (if a customer already had prior loans before this import).
            $existingLoans = DB::table('ledgers')
                ->whereIn('customer_id', $customerIds)
                ->where('ledger_type', 'customer')
                ->where('is_loan', true)
                ->where('status', '!=', 'inactive')
                ->where('balance_amount', '>', 0.009)
                ->orderBy('start_date')
                ->orderBy('id')
                ->get(['id', 'customer_id', 'start_date', 'balance_amount'])
                ->groupBy('customer_id');

            $allTxns = DB::table('transactions')
                ->whereIn('ledger_id', $nonLoanLedgerIds)
                ->where('is_active', true)
                ->orderBy('transaction_date')
                ->orderBy('id')
                ->get([
                    'id', 'transaction_no', 'ledger_id', 'transaction_type', 'amount',
                    'payment_method', 'transaction_date', 'note', 'created_by', 'pdf_import_id', 'created_at',
                ]);

            $ledgerToCust = [];
            foreach ($nonLoanLedgers as $cid => $rows) {
                foreach ($rows as $row) {
                    $ledgerToCust[(int) $row->id] = (int) $cid;
                }
            }

            $creditsByCust = [];
            $reductionsByCust = [];
            foreach ($allTxns as $t) {
                $cid = $ledgerToCust[(int) $t->ledger_id] ?? null;
                if ($cid === null) {
                    continue;
                }
                if ($t->transaction_type === 'credit') {
                    $creditsByCust[$cid][] = $t;
                } elseif ($t->transaction_type === 'payment' || $t->transaction_type === 'debit') {
                    $reductionsByCust[$cid][] = $t;
                }
            }

            // Reserve sequential unique ledger_no and transaction_no counters per sheet.
            $maxLedgerNo = DB::table('ledgers')->where('sheet_id', $sheetId)->max('ledger_no');
            $maxLedgerNum = ($maxLedgerNo && preg_match('/(\d+)$/', (string) $maxLedgerNo, $m)) ? (int) $m[1] : 0;
            $nextLedgerNum = max((int) DB::table('ledgers')->where('sheet_id', $sheetId)->count(), $maxLedgerNum) + 1;
            $existingLedgerNos = array_flip(
                DB::table('ledgers')
                    ->where('sheet_id', $sheetId)
                    ->where('ledger_no', 'like', 'LED-%')
                    ->pluck('ledger_no')
                    ->all()
            );

            $ledgerRowsToInsert = [];
            $creditMeta = []; // tempLedgerNo => credit txn object

            foreach ($customerIds as $cid) {
                $credits = $creditsByCust[$cid] ?? [];
                if (empty($credits)) {
                    $stats['skipped']++;
                    continue;
                }

                $customer = $customers->get($cid);
                $fallbackName = $customer?->name ?? 'Customer';

                foreach ($credits as $credit) {
                    do {
                        $ledgerNo = 'LED-' . str_pad((string) $nextLedgerNum++, 6, '0', STR_PAD_LEFT);
                    } while (isset($existingLedgerNos[$ledgerNo]));
                    $existingLedgerNos[$ledgerNo] = true;

                    $start = Carbon::parse($credit->transaction_date);
                    $ledgerRowsToInsert[] = [
                        'sheet_id'         => $sheetId,
                        'ledger_no'        => $ledgerNo,
                        'customer_id'      => $cid,
                        'supplier_id'      => null,
                        'ledger_type'      => 'customer',
                        'is_loan'          => true,
                        'total_amount'     => 0,
                        'principal_amount' => null,
                        'collection_type'  => 'weekly',
                        'period_days'      => 100,
                        'start_date'       => $start->toDateString(),
                        'due_date'         => $start->copy()->addDays(100)->toDateString(),
                        'paid_amount'      => 0,
                        'balance_amount'   => 0,
                        'status'           => 'active',
                        'remarks'          => $credit->note ?: ('Loan for ' . $fallbackName . ' (migrated)'),
                        'created_by'       => $credit->created_by,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ];

                    $creditMeta[$ledgerNo] = $credit;
                }
            }

            if (empty($ledgerRowsToInsert)) {
                DB::rollBack();
                return $stats;
            }

            $driver = DB::getDriverName();
            $insertChunk = $driver === 'sqlite' ? 40 : 300;
            foreach (array_chunk($ledgerRowsToInsert, $insertChunk) as $chunk) {
                DB::table('ledgers')->insert($chunk);
            }
            $stats['loans'] += count($ledgerRowsToInsert);

            // Fetch newly inserted loan IDs by unique ledger_no.
            $newLedgerNos = array_keys($creditMeta);
            $newLoanIdByNo = [];
            foreach (array_chunk($newLedgerNos, $driver === 'sqlite' ? 400 : 1000) as $noChunk) {
                $rows = DB::table('ledgers')
                    ->where('sheet_id', $sheetId)
                    ->whereIn('ledger_no', $noChunk)
                    ->pluck('id', 'ledger_no');
                foreach ($rows as $no => $lid) {
                    $newLoanIdByNo[$no] = (int) $lid;
                }
            }

            // Build per-customer chronological loan slots + prepare bulk transaction updates & split inserts.
            $loansByCust = [];
            foreach ($existingLoans as $cid => $rows) {
                foreach ($rows as $r) {
                    $loansByCust[(int) $cid][] = [
                        'id'         => (int) $r->id,
                        'start_date' => (string) $r->start_date,
                        'remaining'  => round((float) $r->balance_amount, 2),
                    ];
                }
            }

            $txnLedgerUpdates = []; // txnId => targetLedgerId
            $txnAmountUpdates = []; // txnId => adjustedAmount (for split piece #1)
            $splitInserts     = [];
            $migratedCustIds  = [];
            $beforeBalances   = [];
            $touchedLedgerIds = $nonLoanLedgerIds;

            foreach ($creditMeta as $ledgerNo => $credit) {
                $newLoanId = $newLoanIdByNo[$ledgerNo];
                $cid = $ledgerToCust[(int) $credit->ledger_id];
                $txnLedgerUpdates[(int) $credit->id] = $newLoanId;
                $touchedLedgerIds[] = $newLoanId;

                $loansByCust[$cid][] = [
                    'id'         => $newLoanId,
                    'start_date' => Carbon::parse($credit->transaction_date)->toDateString(),
                    'remaining'  => round((float) $credit->amount, 2),
                ];
            }

            $existingSplitNos = array_flip(
                DB::table('transactions')
                    ->where('sheet_id', $sheetId)
                    ->where('transaction_no', 'like', '%-S%')
                    ->pluck('transaction_no')
                    ->all()
            );

            foreach ($customerIds as $cid) {
                if (empty($creditsByCust[$cid])) {
                    continue;
                }

                $migratedCustIds[] = $cid;
                $beforeBalances[$cid] = round((float) ($customers->get($cid)?->current_balance ?? 0), 2);
                $stats['migrated']++;

                $loanSlots = $loansByCust[$cid] ?? [];
                usort($loanSlots, function ($a, $b) {
                    $cmp = strcmp($a['start_date'], $b['start_date']);
                    return $cmp !== 0 ? $cmp : ($a['id'] <=> $b['id']);
                });

                foreach ($loanSlots as $slot) {
                    $touchedLedgerIds[] = $slot['id'];
                }

                $reductions = $reductionsByCust[$cid] ?? [];
                if (empty($reductions) || empty($loanSlots)) {
                    continue;
                }

                $loanCount = count($loanSlots);

                foreach ($reductions as $reduction) {
                    $left = round((float) $reduction->amount, 2);
                    $pieces = [];

                    for ($i = 0; $i < $loanCount; $i++) {
                        if ($left <= 0.009) {
                            break;
                        }
                        if ($loanSlots[$i]['remaining'] <= 0.009) {
                            continue;
                        }
                        $take = round(min($left, $loanSlots[$i]['remaining']), 2);
                        if ($take <= 0) {
                            continue;
                        }
                        $pieces[] = [$i, $take];
                        $loanSlots[$i]['remaining'] = round($loanSlots[$i]['remaining'] - $take, 2);
                        $left = round($left - $take, 2);
                    }

                    // Any overpayment / unallocated tail attaches to the last loan.
                    if ($left > 0.009) {
                        $lastIdx = $loanCount - 1;
                        if (! empty($pieces) && $pieces[count($pieces) - 1][0] === $lastIdx) {
                            $pieces[count($pieces) - 1][1] = round($pieces[count($pieces) - 1][1] + $left, 2);
                        } else {
                            $pieces[] = [$lastIdx, $left];
                        }
                        $loanSlots[$lastIdx]['remaining'] = round($loanSlots[$lastIdx]['remaining'] - $left, 2);
                    }

                    if (empty($pieces)) {
                        continue;
                    }

                    // First piece reuses the original transaction row.
                    [$firstIdx, $firstAmt] = array_shift($pieces);
                    $txnLedgerUpdates[(int) $reduction->id] = $loanSlots[$firstIdx]['id'];
                    if (abs($firstAmt - (float) $reduction->amount) > 0.001) {
                        $txnAmountUpdates[(int) $reduction->id] = number_format($firstAmt, 2, '.', '');
                    }

                    // Remaining pieces become split rows (-S2, -S3...).
                    $seq = 2;
                    foreach ($pieces as [$loanIdx, $pieceAmt]) {
                        do {
                            $splitNo = $reduction->transaction_no . '-S' . $seq++;
                        } while (isset($existingSplitNos[$splitNo]));
                        $existingSplitNos[$splitNo] = true;

                        $splitInserts[] = [
                            'sheet_id'         => $sheetId,
                            'transaction_no'   => $splitNo,
                            'ledger_id'        => $loanSlots[$loanIdx]['id'],
                            'transaction_type' => $reduction->transaction_type,
                            'amount'           => number_format($pieceAmt, 2, '.', ''),
                            'payment_method'   => $reduction->payment_method,
                            'transaction_date' => $reduction->transaction_date,
                            'note'             => $reduction->note,
                            'is_active'        => true,
                            'created_by'       => $reduction->created_by,
                            'pdf_import_id'    => $reduction->pdf_import_id,
                            'created_at'       => $reduction->created_at ?? $now,
                            'updated_at'       => $now,
                        ];
                        $stats['splits']++;
                    }
                }
            }

            // Apply transaction ledger updates in chunked SQL CASE statements.
            $intCast = $driver === 'mysql' ? 'UNSIGNED' : 'INTEGER';
            $updateChunk = $driver === 'sqlite' ? 120 : 400;
            foreach (array_chunk($txnLedgerUpdates, $updateChunk, true) as $chunkMap) {
                $ids = [];
                $ledgerCases = [];
                $ledgerParams = [];
                $amtCases = [];
                $amtParams = [];

                foreach ($chunkMap as $txnId => $targetLedgerId) {
                    $ids[] = (int) $txnId;
                    $ledgerCases[] = "WHEN ? THEN CAST(? AS {$intCast})";
                    $ledgerParams[] = (int) $txnId;
                    $ledgerParams[] = (int) $targetLedgerId;

                    if (isset($txnAmountUpdates[$txnId])) {
                        $amtCases[] = 'WHEN ? THEN CAST(? AS DECIMAL(15,2))';
                        $amtParams[] = (int) $txnId;
                        $amtParams[] = $txnAmountUpdates[$txnId];
                    }
                }

                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $setAmt = ! empty($amtCases)
                    ? ', amount = CASE id ' . implode(' ', $amtCases) . ' ELSE amount END'
                    : '';

                $sql = 'UPDATE transactions SET '
                    . 'ledger_id = CASE id ' . implode(' ', $ledgerCases) . ' END'
                    . $setAmt
                    . ', updated_at = ? '
                    . "WHERE id IN ({$placeholders})";

                DB::update($sql, array_merge(
                    $ledgerParams,
                    $amtParams,
                    [$now],
                    $ids
                ));
            }

            if (! empty($splitInserts)) {
                $splitChunk = $driver === 'sqlite' ? 50 : 350;
                foreach (array_chunk($splitInserts, $splitChunk) as $chunk) {
                    DB::table('transactions')->insert($chunk);
                }
            }

            // Bulk recalculate all old & new ledgers plus affected customer balances.
            $this->ledgerService->recalculateMany(array_values(array_unique($touchedLedgerIds)));

            // Integrity check: customer balances must remain unchanged within 0.01.
            $afterBalances = DB::table('customers')
                ->whereIn('id', $migratedCustIds)
                ->pluck('current_balance', 'id');

            foreach ($beforeBalances as $cid => $before) {
                $after = round((float) ($afterBalances[$cid] ?? 0), 2);
                if (abs($before - $after) > 0.01) {
                    throw new \RuntimeException("Balance mismatch for customer #{$cid}: {$before} -> {$after}");
                }
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }

            return $stats;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
