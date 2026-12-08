<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\LedgerService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time backfill: converts legacy customer ledgers (one ledger holding many
 * mixed credit/payment/debit entries) into one loan-ledger per historical
 * credit, re-allocating past collections FIFO across those loans.
 *
 * Guarantees every customer's current_balance is unchanged (totals preserved).
 * Re-runnable: customers that already own a loan ledger are skipped.
 */
class MigrateLegacyLoans extends Command
{
    protected $signature = 'loans:migrate-legacy
                            {--dry-run : Report what would change without persisting}
                            {--customer= : Restrict to a single customer id}';

    protected $description = 'Split legacy credit transactions into per-loan ledgers (FIFO collection allocation).';

    public function handle(LedgerService $ledgerService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $customers = Customer::query()
            ->when($this->option('customer'), fn ($q) => $q->where('id', $this->option('customer')))
            ->orderBy('id')
            ->get();

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Processing {$customers->count()} customer(s)...");

        $totals = ['migrated' => 0, 'skipped' => 0, 'loans' => 0, 'splits' => 0, 'failed' => 0];

        foreach ($customers as $customer) {
            // Idempotency: already converted.
            if (Ledger::loans()->where('customer_id', $customer->id)->exists()) {
                $totals['skipped']++;
                continue;
            }

            DB::beginTransaction();
            try {
                $report = $this->migrateCustomer($customer, $ledgerService);

                $customer->refresh();
                $before = round($report['balance_before'], 2);
                $after  = round((float) $customer->current_balance, 2);

                if (abs($before - $after) > 0.01) {
                    DB::rollBack();
                    $totals['failed']++;
                    $this->error("  ✗ {$customer->name} (#{$customer->id}) balance mismatch: {$before} -> {$after}. Skipped.");
                    continue;
                }

                if ($report['loans'] === 0) {
                    DB::rollBack();
                    $totals['skipped']++;
                    continue;
                }

                if ($dryRun) {
                    DB::rollBack();
                } else {
                    DB::commit();
                }

                $totals['migrated']++;
                $totals['loans']  += $report['loans'];
                $totals['splits'] += $report['splits'];
                $this->line("  ✓ {$customer->name} (#{$customer->id}): {$report['loans']} loan(s), {$report['splits']} split(s), balance {$after} ✓");
            } catch (\Throwable $e) {
                DB::rollBack();
                $totals['failed']++;
                $this->error("  ✗ {$customer->name} (#{$customer->id}): {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info(sprintf(
            '%sDone. Migrated: %d, Skipped: %d, Failed: %d, Loans created: %d, Splits: %d',
            $dryRun ? '[DRY RUN] ' : '',
            $totals['migrated'], $totals['skipped'], $totals['failed'], $totals['loans'], $totals['splits']
        ));

        return $totals['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array{balance_before: float, loans: int, splits: int}
     */
    private function migrateCustomer(Customer $customer, LedgerService $ledgerService): array
    {
        $balanceBefore = (float) $customer->current_balance;

        // Existing non-loan customer ledgers and all their transactions.
        $ledgers = Ledger::where('customer_id', $customer->id)
            ->where('ledger_type', 'customer')
            ->where('is_loan', false)
            ->pluck('id');

        $txns = Transaction::whereIn('ledger_id', $ledgers)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $credits    = $txns->where('transaction_type', 'credit')->values();
        $reductions = $txns->whereIn('transaction_type', ['payment', 'debit'])->values();

        // Customers with no credits have no loans — leave their entries as-is.
        if ($credits->isEmpty()) {
            return ['balance_before' => $balanceBefore, 'loans' => 0, 'splits' => 0];
        }

        // Pass 1: one loan-ledger per credit (oldest first), move the credit onto it.
        $loans = [];          // ordered list of [ledger, remainingCapacity]
        foreach ($credits as $credit) {
            $start = Carbon::parse($credit->transaction_date);
            $loan = $ledgerService->create([
                'ledger_type'     => 'customer',
                'customer_id'     => $customer->id,
                'is_loan'         => true,
                'collection_type' => 'daily',
                'period_days'     => 100,
                'start_date'      => $start->toDateString(),
                'due_date'        => $start->copy()->addDays(100)->toDateString(),
                'status'          => 'active',
                'remarks'         => 'Legacy loan (migrated)',
            ]);

            $credit->ledger_id = $loan->id;
            $credit->save();

            $loans[] = ['ledger' => $loan, 'cap' => (float) $credit->amount];
        }

        $loanCount = count($loans);
        $splits = 0;

        // Pass 2: allocate reductions FIFO across loans (split rows when spanning).
        foreach ($reductions as $reduction) {
            $remaining = (float) $reduction->amount;
            $pieces = []; // [loanIndex, amount]

            foreach ($loans as $i => &$loan) {
                if ($remaining <= 0.009) {
                    break;
                }
                if ($loan['cap'] <= 0.009) {
                    continue;
                }
                $take = min($loan['cap'], $remaining);
                $pieces[] = [$i, $take];
                $loan['cap'] -= $take;
                $remaining   -= $take;
            }
            unset($loan);

            // Overpayment leftover -> attach to the last loan.
            if ($remaining > 0.009) {
                $pieces[] = [$loanCount - 1, $remaining];
            }

            $this->materialize($reduction, $pieces, $loans, $splits);
        }

        // Recalculate every loan ledger (sets paid/balance + auto status) and
        // the now-empty source ledger(s).
        foreach ($loans as $loan) {
            $ledgerService->recalculate($loan['ledger']->fresh());
        }
        foreach ($ledgers as $ledgerId) {
            if ($ledger = Ledger::find($ledgerId)) {
                $ledgerService->recalculate($ledger);
            }
        }

        return ['balance_before' => $balanceBefore, 'loans' => $loanCount, 'splits' => $splits];
    }

    /**
     * Assign a reduction transaction to its allocated loan piece(s). The first
     * piece reuses the original row; extra pieces are cloned with a unique no.
     *
     * @param  array<int, array{0:int,1:float}>  $pieces
     */
    private function materialize(Transaction $reduction, array $pieces, array $loans, int &$splits): void
    {
        if (empty($pieces)) {
            return;
        }

        [$firstIdx, $firstAmt] = $pieces[0];
        $reduction->ledger_id = $loans[$firstIdx]['ledger']->id;
        $reduction->amount    = round($firstAmt, 2);
        $reduction->save();

        foreach (array_slice($pieces, 1) as $n => [$idx, $amt]) {
            $splits++;
            Transaction::create([
                'transaction_no'   => $reduction->transaction_no . '-S' . ($n + 2),
                'ledger_id'        => $loans[$idx]['ledger']->id,
                'transaction_type' => $reduction->transaction_type,
                'amount'           => round($amt, 2),
                'payment_method'   => $reduction->payment_method,
                'transaction_date' => $reduction->transaction_date,
                'note'             => trim(($reduction->note ?? '') . ' (split)'),
                'is_active'        => $reduction->is_active,
                'created_by'       => $reduction->created_by,
                'pdf_import_id'    => $reduction->pdf_import_id,
            ]);
        }
    }
}
