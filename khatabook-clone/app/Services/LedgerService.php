<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use Illuminate\Support\Str;

class LedgerService
{
    /**
     * Generate a unique sequential ledger number (LED-000001).
     */
    public function generateLedgerNo(): string
    {
        $next = (Ledger::max('id') ?? 0) + 1;

        return 'LED-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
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
     */
    public function primaryLedgerFor(string $type, int $partyId): Ledger
    {
        $column = $type === 'customer' ? 'customer_id' : 'supplier_id';

        $ledger = Ledger::where('ledger_type', $type)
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
            'ledger_type' => $type,
            $column => $partyId,
            'remarks' => 'Primary ledger for ' . $party->name,
        ]);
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

        $ledger->save();

        $this->recalculateParty($ledger);
    }

    /**
     * Recalculate the owning party's current balance from all of its ledgers.
     */
    public function recalculateParty(Ledger $ledger): void
    {
        if ($ledger->ledger_type === 'customer' && $ledger->customer_id) {
            $party = Customer::find($ledger->customer_id);
            $column = 'customer_id';
        } elseif ($ledger->ledger_type === 'supplier' && $ledger->supplier_id) {
            $party = Supplier::find($ledger->supplier_id);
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
        $ledgerBalance = (float) Ledger::where($column, $party->id)
            ->where('status', '!=', 'inactive')
            ->sum('balance_amount');
        $party->current_balance = (float) $party->opening_balance + $ledgerBalance;
        $party->save();
    }
}
