<?php

namespace App\Services;

use App\Models\Ledger;
use App\Models\Transaction;
use App\Support\SheetContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(private LedgerService $ledgerService) {}

    /**
     * Generate a unique sequential transaction number (TXN-00000001).
     */
    public function generateTransactionNo(): string
    {
        return SheetContext::nextCode(Transaction::class, 'transaction_no', 'TXN-', 8);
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
            $txnDate = ! empty($data['transaction_date'])
                ? Carbon::parse($data['transaction_date'])->toDateString()
                : now()->toDateString();
            $collectedAt = $data['collected_at'] ?? (
                $txnDate === now()->toDateString()
                    ? now()
                    : Carbon::parse($txnDate)->setTimeFrom(now())
            );

            $transaction = Transaction::create([
                'sheet_id' => $ledger->sheet_id ?? SheetContext::activeId(),
                'transaction_no' => $this->generateTransactionNo(),
                'ledger_id' => $ledger->id,
                'transaction_type' => $data['transaction_type'],
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'] ?? 'cash',
                'transaction_date' => $txnDate,
                'collected_at' => $collectedAt,
                'collector_lat' => $data['collector_lat'] ?? null,
                'collector_lng' => $data['collector_lng'] ?? null,
                'note' => $data['note'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'created_by' => $data['created_by'] ?? auth()->id(),
                'pdf_import_id' => $data['pdf_import_id'] ?? null,
            ]);

            // If the customer has no permanent location mapped yet, auto-populate it
            // from this entry's collector GPS. Once mapped, never overwrite it.
            if (
                $ledger->ledger_type === 'customer'
                && $ledger->customer_id
                && $transaction->collector_lat !== null
                && $transaction->collector_lng !== null
            ) {
                $customer = $ledger->customer;
                if ($customer && ($customer->latitude === null || $customer->longitude === null)) {
                    $customer->update([
                        'latitude'  => $transaction->collector_lat,
                        'longitude' => $transaction->collector_lng,
                    ]);
                }
            }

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
            $newDate = array_key_exists('transaction_date', $data) && $data['transaction_date']
                ? Carbon::parse($data['transaction_date'])->toDateString()
                : $transaction->transaction_date?->toDateString();

            $collectedAt = $data['collected_at'] ?? null;
            if ($collectedAt === null) {
                $existingDate = $transaction->transaction_date?->toDateString();
                if ($newDate && $existingDate && $newDate !== $existingDate) {
                    $baseTime = $transaction->collected_at ?? $transaction->created_at ?? now();
                    $collectedAt = Carbon::parse($newDate)->setTimeFrom($baseTime);
                } else {
                    $collectedAt = $transaction->collected_at;
                }
            }

            $wasCredit = $transaction->transaction_type === 'credit';
            $transaction->update([
                'transaction_type' => $data['transaction_type'] ?? $transaction->transaction_type,
                'amount' => $data['amount'] ?? $transaction->amount,
                'payment_method' => $data['payment_method'] ?? $transaction->payment_method,
                'transaction_date' => $newDate ?? $transaction->transaction_date,
                'collected_at' => $collectedAt,
                'collector_lat' => array_key_exists('collector_lat', $data) ? $data['collector_lat'] : $transaction->collector_lat,
                'collector_lng' => array_key_exists('collector_lng', $data) ? $data['collector_lng'] : $transaction->collector_lng,
                'note' => $data['note'] ?? $transaction->note,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $transaction->is_active,
            ]);

            $ledger = $transaction->ledger;
            if ($ledger && $ledger->is_loan && ($wasCredit || $transaction->transaction_type === 'credit')) {
                $this->syncLoanStatusWithCredits($ledger);
            }

            $this->ledgerService->recalculate($ledger->fresh());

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

            $ledger = $transaction->ledger;
            if ($ledger && $ledger->is_loan && $transaction->transaction_type === 'credit') {
                $this->syncLoanStatusWithCredits($ledger);
            }

            $this->ledgerService->recalculate($ledger->fresh());

            return $transaction;
        });
    }

    /**
     * Delete a transaction and recalculate balances.
     * Deleting a loan's disbursal credit cleans up the orphan loan + discount/referral.
     */
    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $ledger      = $transaction->ledger;
            $deletedType = $transaction->transaction_type;
            $transaction->delete();

            if ($ledger && $ledger->is_loan) {
                if (! $ledger->transactions()->exists()) {
                    $ledger->delete();
                    $this->ledgerService->recalculateParty($ledger);

                    return;
                }

                if ($deletedType === 'credit' && ! $ledger->transactions()->where('transaction_type', 'credit')->exists()) {
                    $ledger->update([
                        'principal_amount'     => null,
                        'discount_amount'      => 0,
                        'referral_bonus'       => 0,
                        'referral_customer_id' => null,
                        'incentive_note'       => null,
                        'status'               => 'inactive',
                    ]);
                }
            }

            $this->ledgerService->recalculate($ledger->fresh());
        });
    }

    private function syncLoanStatusWithCredits(Ledger $ledger): void
    {
        $hasActiveCredit = $ledger->transactions()
            ->where('is_active', true)
            ->where('transaction_type', 'credit')
            ->exists();

        if (! $hasActiveCredit && $ledger->status !== 'inactive') {
            $ledger->update(['status' => 'inactive']);
        } elseif ($hasActiveCredit && $ledger->status === 'inactive') {
            $ledger->update(['status' => 'active']);
        }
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
