<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Support\SheetContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LedgerService
{
    /**
     * Generate a unique sequential ledger number (LED-000001).
     */
    public function generateLedgerNo(): string
    {
        return SheetContext::nextCode(Ledger::class, 'ledger_no', 'LED-', 6);
    }

    /**
     * Create a ledger for a customer or supplier.
     */
    public function create(array $data): Ledger
    {
        $data['ledger_no'] = $data['ledger_no'] ?? $this->generateLedgerNo();
        $data['created_by'] = $data['created_by'] ?? auth()->id();

        return Ledger::create($data);
    }

    /**
     * Fetch (or lazily create) the primary ledger for a party so that
     * quick transactions always have a ledger to attach to.
     * Prefers an existing non-loan ledger so quick entries don't accidentally
     * land on a closed/completed loan ledger.
     */
    public function primaryLedgerFor(string $type, int $partyId): Ledger
    {
        $column = $type === 'customer' ? 'customer_id' : 'supplier_id';

        $ledger = Ledger::where('ledger_type', $type)
            ->where($column, $partyId)
            ->where('is_loan', false)
            ->orderBy('id')
            ->first()
            ?? Ledger::where('ledger_type', $type)
                ->where($column, $partyId)
                ->orderBy('id')
                ->first();

        if ($ledger) {
            return $ledger;
        }

        $party = $type === 'customer'
            ? Customer::findOrFail($partyId)
            : Supplier::findOrFail($partyId);

        return $this->create([
            'sheet_id' => $party->sheet_id ?? SheetContext::activeId(),
            'ledger_type' => $type,
            $column => $partyId,
            'remarks' => 'Primary ledger for ' . $party->name,
        ]);
    }

    /**
     * Build a map of transaction id => ledger running balance *as of* that
     * active transaction. Used on Transactions and Reports lists so closing
     * a loan shows ₹0.00 / Settled on that row even when a newer loan exists.
     *
     * @param  iterable<\App\Models\Transaction>  $transactions
     * @return array<int, float>
     */
    public function entryBalanceMap(iterable $transactions): array
    {
        $collection = collect($transactions);
        $ledgerIds  = $collection->pluck('ledger_id')->filter()->unique()->values()->all();

        if (empty($ledgerIds)) {
            return [];
        }

        $ledgers = Ledger::with(['customer', 'supplier'])
            ->whereIn('id', $ledgerIds)
            ->get()
            ->keyBy('id');

        // For non-loan ledgers that act as the party's primary ledger, seed
        // running balance with the party's opening_balance in one grouped query.
        $custNonLoanIds = [];
        $suppNonLoanIds = [];
        foreach ($ledgers as $ledger) {
            if ($ledger->is_loan) {
                continue;
            }
            if ($ledger->ledger_type === 'customer' && $ledger->customer_id) {
                $custNonLoanIds[$ledger->customer_id] = true;
            } elseif ($ledger->ledger_type === 'supplier' && $ledger->supplier_id) {
                $suppNonLoanIds[$ledger->supplier_id] = true;
            }
        }

        $primaryIds = [];
        if (! empty($custNonLoanIds)) {
            Ledger::where('ledger_type', 'customer')
                ->where('is_loan', false)
                ->whereIn('customer_id', array_keys($custNonLoanIds))
                ->selectRaw('customer_id, MIN(id) as min_id')
                ->groupBy('customer_id')
                ->pluck('min_id', 'customer_id')
                ->each(function ($minId, $cid) use (&$primaryIds) {
                    $primaryIds['customer:' . $cid] = (int) $minId;
                });
        }
        if (! empty($suppNonLoanIds)) {
            Ledger::where('ledger_type', 'supplier')
                ->where('is_loan', false)
                ->whereIn('supplier_id', array_keys($suppNonLoanIds))
                ->selectRaw('supplier_id, MIN(id) as min_id')
                ->groupBy('supplier_id')
                ->pluck('min_id', 'supplier_id')
                ->each(function ($minId, $sid) use (&$primaryIds) {
                    $primaryIds['supplier:' . $sid] = (int) $minId;
                });
        }

        $running = [];
        foreach ($ledgers as $id => $ledger) {
            if ($ledger->is_loan) {
                $running[$id] = 0.0;
                continue;
            }
            $fk  = $ledger->ledger_type === 'customer' ? 'customer_id' : 'supplier_id';
            $pid = $ledger->{$fk};
            $isPrimary = $pid && ($primaryIds[$ledger->ledger_type . ':' . $pid] ?? null) === (int) $id;
            $party = $ledger->customer ?? $ledger->supplier;
            $running[$id] = $isPrimary && $party ? (float) $party->opening_balance : 0.0;
        }

        $map = [];
        DB::table('transactions')
            ->whereIn('ledger_id', $ledgerIds)
            ->where('is_active', true)
            ->orderBy('ledger_id')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get(['id', 'ledger_id', 'transaction_type', 'amount'])
            ->each(function ($t) use (&$map, &$running) {
                $bal = $running[$t->ledger_id] ?? 0.0;
                $bal += $t->transaction_type === 'credit' ? (float) $t->amount : -(float) $t->amount;
                $running[$t->ledger_id] = $bal;
                $map[$t->id] = round($bal, 2);
            });

        return $map;
    }

    /**
     * Recalculate a ledger's aggregate amounts from its transactions.
     */
    public function recalculate(Ledger $ledger): void
    {
        $totals = $ledger->transactions()
            ->where('is_active', true)
            ->selectRaw('transaction_type, COALESCE(SUM(amount), 0) as total')
            ->groupBy('transaction_type')
            ->pluck('total', 'transaction_type');

        $credits = (float) ($totals['credit'] ?? 0);
        $debits = (float) ($totals['debit'] ?? 0);
        $payments = (float) ($totals['payment'] ?? 0);

        $ledger->total_amount = $credits;
        $ledger->paid_amount = $debits + $payments;
        $ledger->balance_amount = $credits - $debits - $payments;

        // Loan auto-status: a fully-collected loan is "completed"; if a
        // collection is later removed and a balance reopens, it becomes
        // "active" again. A manually "inactive" loan is left untouched.
        if ($ledger->is_loan && $ledger->status !== 'inactive') {
            $ledger->status = $ledger->balance_amount <= 0.009 ? 'completed' : 'active';
        }

        if ($ledger->isDirty()) {
            $ledger->save();
        }

        $this->recalculateParty($ledger);
    }

    /**
     * Recalculate the owning party's current balance from all of its ledgers.
     */
    public function recalculateParty(Ledger $ledger): void
    {
        if ($ledger->ledger_type === 'customer' && $ledger->customer_id) {
            $party = $ledger->relationLoaded('customer') && $ledger->customer
                ? $ledger->customer
                : Customer::withoutGlobalScope('sheet')->find($ledger->customer_id);
            $column = 'customer_id';
        } elseif ($ledger->ledger_type === 'supplier' && $ledger->supplier_id) {
            $party = $ledger->relationLoaded('supplier') && $ledger->supplier
                ? $ledger->supplier
                : Supplier::withoutGlobalScope('sheet')->find($ledger->supplier_id);
            $column = 'supplier_id';
        } else {
            return;
        }

        if (! $party) {
            return;
        }

        // Exclude intentionally-inactivated loans from the rolled-up balance.
        // Non-loan ledgers default to status 'active', so this only removes
        // loans the user has marked inactive (consistent with how inactive
        // transactions are excluded everywhere else).
        $ledgerBalance = (float) Ledger::withoutGlobalScope('sheet')
            ->where($column, $party->id)
            ->where('status', '!=', 'inactive')
            ->sum('balance_amount');
        $party->current_balance = (float) $party->opening_balance + $ledgerBalance;
        if ($party->isDirty()) {
            $party->save();
        }
    }

    /**
     * Bulk-recalculate many ledgers and their owning parties in a handful of
     * aggregated queries (avoids O(N) round-trips during large batch imports).
     *
     * @param  array<int>  $ledgerIds
     */
    public function recalculateMany(array $ledgerIds): void
    {
        $ledgerIds = array_values(array_unique(array_map('intval', $ledgerIds)));
        if (empty($ledgerIds)) {
            return;
        }

        $now = now()->toDateTimeString();

        foreach (array_chunk($ledgerIds, 250) as $chunkIds) {
            $ledgers = DB::table('ledgers')
                ->whereIn('id', $chunkIds)
                ->get(['id', 'is_loan', 'status'])
                ->keyBy('id');

            if ($ledgers->isEmpty()) {
                continue;
            }

            $agg = DB::table('transactions')
                ->whereIn('ledger_id', $chunkIds)
                ->where('is_active', true)
                ->groupBy('ledger_id')
                ->selectRaw('ledger_id')
                ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END), 0) as credits")
                ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type IN ('debit', 'payment') THEN amount ELSE 0 END), 0) as paid")
                ->get()
                ->keyBy('ledger_id');

            $totalCases   = [];
            $paidCases    = [];
            $balanceCases = [];
            $statusCases  = [];

            $totalParams   = [];
            $paidParams    = [];
            $balanceParams = [];
            $statusParams  = [];
            $idsInOrder    = [];

            foreach ($ledgers as $id => $l) {
                $row     = $agg->get($id);
                $credits = round((float) ($row->credits ?? 0), 2);
                $paid    = round((float) ($row->paid ?? 0), 2);
                $balance = round($credits - $paid, 2);

                $status = $l->status;
                if ($l->is_loan && $l->status !== 'inactive') {
                    $status = $balance <= 0.009 ? 'completed' : 'active';
                }

                $idsInOrder[]    = (int) $id;
                $totalCases[]    = 'WHEN ? THEN CAST(? AS DECIMAL(15,2))';
                $paidCases[]     = 'WHEN ? THEN CAST(? AS DECIMAL(15,2))';
                $balanceCases[]  = 'WHEN ? THEN CAST(? AS DECIMAL(15,2))';
                $statusCases[]   = 'WHEN ? THEN ?';

                $totalParams[]   = (int) $id;
                $totalParams[]   = number_format($credits, 2, '.', '');
                $paidParams[]    = (int) $id;
                $paidParams[]    = number_format($paid, 2, '.', '');
                $balanceParams[] = (int) $id;
                $balanceParams[] = number_format($balance, 2, '.', '');
                $statusParams[]  = (int) $id;
                $statusParams[]  = $status;
            }

            $placeholders = implode(',', array_fill(0, count($idsInOrder), '?'));
            $sql = 'UPDATE ledgers SET '
                . 'total_amount = CASE id ' . implode(' ', $totalCases) . ' END, '
                . 'paid_amount = CASE id ' . implode(' ', $paidCases) . ' END, '
                . 'balance_amount = CASE id ' . implode(' ', $balanceCases) . ' END, '
                . 'status = CASE id ' . implode(' ', $statusCases) . ' END, '
                . 'updated_at = ? '
                . "WHERE id IN ({$placeholders})";

            DB::update($sql, array_merge(
                $totalParams,
                $paidParams,
                $balanceParams,
                $statusParams,
                [$now],
                $idsInOrder
            ));
        }

        // Recalculate owning customers & suppliers in bulk
        $customerIds = DB::table('ledgers')
            ->whereIn('id', $ledgerIds)
            ->where('ledger_type', 'customer')
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id')
            ->all();

        $this->recalculatePartiesBulk('customers', 'customer_id', $customerIds, $now);

        $supplierIds = DB::table('ledgers')
            ->whereIn('id', $ledgerIds)
            ->where('ledger_type', 'supplier')
            ->whereNotNull('supplier_id')
            ->distinct()
            ->pluck('supplier_id')
            ->all();

        $this->recalculatePartiesBulk('suppliers', 'supplier_id', $supplierIds, $now);
    }

    private function recalculatePartiesBulk(string $table, string $fkColumn, array $partyIds, string $now): void
    {
        $partyIds = array_values(array_unique(array_map('intval', $partyIds)));
        if (empty($partyIds)) {
            return;
        }

        foreach (array_chunk($partyIds, 250) as $chunkIds) {
            $sums = DB::table('ledgers')
                ->whereIn($fkColumn, $chunkIds)
                ->where('status', '!=', 'inactive')
                ->groupBy($fkColumn)
                ->selectRaw("{$fkColumn} as party_id, COALESCE(SUM(balance_amount), 0) as ledger_bal")
                ->pluck('ledger_bal', 'party_id');

            $cases  = [];
            $params = [];
            foreach ($chunkIds as $pid) {
                $bal = round((float) ($sums[$pid] ?? 0), 2);
                $cases[]  = 'WHEN ? THEN CAST(? AS DECIMAL(15,2))';
                $params[] = (int) $pid;
                $params[] = number_format($bal, 2, '.', '');
            }

            $placeholders = implode(',', array_fill(0, count($chunkIds), '?'));
            $sql = "UPDATE {$table} SET "
                . 'current_balance = opening_balance + (CASE id ' . implode(' ', $cases) . ' END), '
                . 'updated_at = ? '
                . "WHERE id IN ({$placeholders})";

            DB::update($sql, array_merge($params, [$now], $chunkIds));
        }
    }
}
