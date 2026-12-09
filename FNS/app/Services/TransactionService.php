<?php

namespace App\Services;

use App\Models\Ledger;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(private LedgerService $ledgerService) {}

    /**
     * Generate a unique sequential transaction number (TXN-00000001).
     */
    public function generateTransactionNo(): string
    {
        $next = (Transaction::max('id') ?? 0) + 1;

        return 'TXN-' . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
    }

    /**
     * Record a transaction and update ledger + party balances atomically.
     *
     * Accepts either a ledger_id, or a party (ledger_type + customer_id/supplier_id)
     * in which case the party's primary ledger is used.
     */
    public function record(array $data): Transaction
    {
        return DB::transaction(function () use ($data) {
            $ledger = $this->resolveLedger($data);

            $transaction = Transaction::create([
                'transaction_no' => $this->generateTransactionNo(),
                'ledger_id' => $ledger->id,
                'transaction_type' => $data['transaction_type'],
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'] ?? 'cash',
                'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
                'note' => $data['note'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'created_by' => $data['created_by'] ?? auth()->id(),
                'pdf_import_id' => $data['pdf_import_id'] ?? null,
            ]);

            $this->ledgerService->recalculate($ledger->fresh());

            return $transaction;
        });
    }

    /**
     * Update an existing transaction and recalculate balances.
     */
    public function update(Transaction $transaction, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data) {
            $transaction->update([
                'transaction_type' => $data['transaction_type'] ?? $transaction->transaction_type,
                'amount' => $data['amount'] ?? $transaction->amount,
                'payment_method' => $data['payment_method'] ?? $transaction->payment_method,
                'transaction_date' => $data['transaction_date'] ?? $transaction->transaction_date,
                'note' => $data['note'] ?? $transaction->note,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $transaction->is_active,
            ]);

            $this->ledgerService->recalculate($transaction->ledger);

            return $transaction;
        });
    }

    /**
     * Activate / inactivate a transaction and recalculate balances.
     * Inactive transactions are excluded from all balance calculations.
     */
    public function setActive(Transaction $transaction, bool $isActive): Transaction
    {
        return DB::transaction(function () use ($transaction, $isActive) {
            $transaction->update(['is_active' => $isActive]);
            $this->ledgerService->recalculate($transaction->ledger);

            return $transaction;
        });
    }

    /**
     * Delete a transaction and recalculate balances.
     */
    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $ledger = $transaction->ledger;
            $transaction->delete();
            $this->ledgerService->recalculate($ledger->fresh());
        });
    }

    private function resolveLedger(array $data): Ledger
    {
        if (! empty($data['ledger_id'])) {
            return Ledger::findOrFail($data['ledger_id']);
        }

        $type = $data['ledger_type'];
        $partyId = $type === 'customer' ? $data['customer_id'] : $data['supplier_id'];

        return $this->ledgerService->primaryLedgerFor($type, (int) $partyId);
    }
}
