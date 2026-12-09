<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LoanService
{
    public function __construct(
        private LedgerService $ledgerService,
        private TransactionService $transactionService,
    ) {}

    /**
     * Create a new loan for a customer: a dedicated loan-ledger plus the
     * disbursal recorded as a single `credit` transaction on it.
     *
     * Expected $data keys: amount (given), principal (optional),
     * collection_type (daily|weekly), period_days, start_date,
     * payment_method, note.
     */
    public function create(Customer $customer, array $data): Ledger
    {
        return DB::transaction(function () use ($customer, $data) {
            $startDate = ! empty($data['start_date'])
                ? Carbon::parse($data['start_date'])
                : now();

            $requestedType = $data['collection_type'] ?? 'weekly';
            $collectionType = in_array($requestedType, ['daily', 'weekly', 'monthly'], true)
                ? $requestedType
                : 'weekly';

            $defaultDays = match ($collectionType) {
                'weekly'  => 70,
                'monthly' => 180,
                default   => 100,
            };
            $periodDays = (int) ($data['period_days'] ?? $defaultDays);

            $loan = $this->ledgerService->create([
                'ledger_type'      => 'customer',
                'customer_id'      => $customer->id,
                'is_loan'          => true,
                'principal_amount' => $data['principal'] ?? null,
                'collection_type'  => $collectionType,
                'period_days'      => $periodDays,
                'start_date'       => $startDate->toDateString(),
                'due_date'         => $startDate->copy()->addDays($periodDays)->toDateString(),
                'status'           => 'active',
                'remarks'          => $data['note'] ?? ('Loan for ' . $customer->name),
            ]);

            // Disbursal — a single credit on this loan ledger.
            $this->transactionService->record([
                'ledger_id'        => $loan->id,
                'transaction_type' => 'credit',
                'amount'           => $data['amount'],
                'payment_method'   => $data['payment_method'] ?? 'cash',
                'transaction_date' => $startDate->toDateString(),
                'note'             => $data['note'] ?? null,
            ]);

            return $loan->fresh();
        });
    }

    /**
     * Record a collection (payment) against a loan. Ledger recalculation and
     * loan auto-completion happen inside TransactionService/LedgerService.
     */
    public function recordCollection(Ledger $loan, array $data): Transaction
    {
        return $this->transactionService->record([
            'ledger_id'        => $loan->id,
            'transaction_type' => 'payment',
            'amount'           => $data['amount'],
            'payment_method'   => $data['payment_method'] ?? 'cash',
            'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
            'collected_at'     => $data['collected_at'] ?? now(),
            'collector_lat'    => $data['collector_lat'] ?? null,
            'collector_lng'    => $data['collector_lng'] ?? null,
            'note'             => $data['note'] ?? null,
        ]);
    }

    public function markCompleted(Ledger $loan): void
    {
        $loan->update(['status' => 'completed']);
    }

    public function markInactive(Ledger $loan): void
    {
        $loan->update(['status' => 'inactive']);
        $this->ledgerService->recalculateParty($loan);
    }

    /**
     * Reactivate an inactive loan; recalculate so its status reflects the
     * real balance (active vs completed).
     */
    public function reactivate(Ledger $loan): void
    {
        $loan->update(['status' => 'active']);
        $this->ledgerService->recalculate($loan->fresh());
    }
}
