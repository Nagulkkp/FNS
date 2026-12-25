<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Support\SheetContext;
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
            // Issuing a new loan reactivates an inactive, nill (missing), or not_payable customer
            // so both their pending old loan(s) and the new active loan appear in collections.
            $reactivate = [];
            if ($customer->status !== 'active') {
                $reactivate['status'] = 'active';
            }
            if ($customer->has_missing_amount) {
                $reactivate['has_missing_amount'] = false;
            }
            if ($customer->payment_flag === 'not_payable') {
                $reactivate['payment_flag'] = null;
            }
            if (! empty($reactivate)) {
                $customer->update($reactivate);
            }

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

            $discountAmount = round((float) ($data['discount_amount'] ?? 0), 2);
            $referralBonus  = round((float) ($data['referral_bonus'] ?? 0), 2);

            $loan = $this->ledgerService->create([
                'sheet_id'             => $customer->sheet_id ?? SheetContext::activeId(),
                'ledger_type'          => 'customer',
                'customer_id'          => $customer->id,
                'is_loan'              => true,
                'principal_amount'     => $data['principal'] ?? null,
                'discount_amount'      => $discountAmount,
                'referral_bonus'       => $referralBonus,
                'referral_customer_id' => ! empty($data['referral_customer_id']) ? (int) $data['referral_customer_id'] : null,
                'incentive_note'       => $data['incentive_note'] ?? null,
                'collection_type'      => $collectionType,
                'period_days'          => $periodDays,
                'start_date'           => $startDate->toDateString(),
                'due_date'             => $startDate->copy()->addDays($periodDays)->toDateString(),
                'status'               => 'active',
                'remarks'              => $data['note'] ?? ('Loan for ' . $customer->name),
            ]);

            // Disbursal — a single credit on this loan ledger.
            $collectedAt = $startDate->toDateString() === now()->toDateString()
                ? now()
                : $startDate->copy()->setTimeFrom(now());

            $this->transactionService->record([
                'ledger_id'        => $loan->id,
                'transaction_type' => 'credit',
                'amount'           => $data['amount'],
                'payment_method'   => $data['payment_method'] ?? 'cash',
                'transaction_date' => $startDate->toDateString(),
                'collected_at'     => $collectedAt,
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
        $txnDate = ! empty($data['transaction_date'])
            ? Carbon::parse($data['transaction_date'])->toDateString()
            : now()->toDateString();

        $collectedAt = $data['collected_at'] ?? (
            $txnDate === now()->toDateString()
                ? now()
                : Carbon::parse($txnDate)->setTimeFrom(now())
        );

        return $this->transactionService->record([
            'ledger_id'        => $loan->id,
            'transaction_type' => 'payment',
            'amount'           => $data['amount'],
            'payment_method'   => $data['payment_method'] ?? 'cash',
            'transaction_date' => $txnDate,
            'collected_at'     => $collectedAt,
            'collector_lat'    => $data['collector_lat'] ?? null,
            'collector_lng'    => $data['collector_lng'] ?? null,
            'note'             => $data['note'] ?? null,
        ]);
    }

    /**
     * Update loan details and (when changed) adjust the loan's disbursal credit
     * atomically so total_amount, balance_amount, status, and party balance stay in sync.
     */
    public function updateDetails(Ledger $loan, array $data): Ledger
    {
        return DB::transaction(function () use ($loan, $data) {
            $start   = Carbon::parse($data['start_date']);
            $dueDate = $start->copy()->addDays((int) $data['period_days']);

            $updatePayload = [
                'principal_amount' => ! empty($data['principal_amount']) ? $data['principal_amount'] : null,
                'start_date'       => $start->toDateString(),
                'due_date'         => $dueDate->toDateString(),
                'period_days'      => (int) $data['period_days'],
                'collection_type'  => $data['collection_type'],
                'remarks'          => $data['remarks'] ?? $loan->remarks,
            ];

            if (array_key_exists('discount_amount', $data)) {
                $updatePayload['discount_amount'] = round((float) ($data['discount_amount'] ?? 0), 2);
            }
            if (array_key_exists('referral_bonus', $data)) {
                $updatePayload['referral_bonus'] = round((float) ($data['referral_bonus'] ?? 0), 2);
            }
            if (array_key_exists('referral_customer_id', $data)) {
                $updatePayload['referral_customer_id'] = ! empty($data['referral_customer_id']) ? (int) $data['referral_customer_id'] : null;
            }
            if (array_key_exists('incentive_note', $data)) {
                $updatePayload['incentive_note'] = $data['incentive_note'] ?: null;
            }

            $loan->update($updatePayload);

            if (array_key_exists('loan_amount', $data) && $data['loan_amount'] !== null) {
                $newAmount     = round((float) $data['loan_amount'], 2);
                $currentAmount = round((float) $loan->total_amount, 2);

                if (abs($newAmount - $currentAmount) > 0.001) {
                    $credits = Transaction::where('ledger_id', $loan->id)
                        ->where('is_active', true)
                        ->where('transaction_type', 'credit')
                        ->orderBy('id')
                        ->get();

                    if ($credits->isEmpty()) {
                        $this->transactionService->record([
                            'ledger_id'        => $loan->id,
                            'transaction_type' => 'credit',
                            'amount'           => $newAmount,
                            'payment_method'   => 'cash',
                            'transaction_date' => $start->toDateString(),
                            'collected_at'     => $start->isToday() ? now() : $start->copy()->setTimeFrom(now()),
                            'note'             => $loan->remarks,
                        ]);
                    } elseif ($credits->count() === 1) {
                        $this->transactionService->update($credits->first(), [
                            'amount' => $newAmount,
                        ]);
                    } else {
                        $primaryCredit = $credits->first();
                        $otherCredits  = $credits->slice(1);
                        $otherSum      = round((float) $otherCredits->sum('amount'), 2);

                        if ($newAmount > $otherSum) {
                            $this->transactionService->update($primaryCredit, [
                                'amount' => round($newAmount - $otherSum, 2),
                            ]);
                        } else {
                            foreach ($otherCredits as $extra) {
                                $extra->update(['is_active' => false]);
                            }
                            $this->transactionService->update($primaryCredit, [
                                'amount' => $newAmount,
                            ]);
                        }
                    }
                }
            }

            return $loan->fresh();
        });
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

    /**
     * Permanently delete a loan along with its transactions, discount, and
     * referral bonus records, then recalculate the owning customer's balance.
     */
    public function delete(Ledger $loan): void
    {
        DB::transaction(function () use ($loan) {
            $loan->transactions()->delete();
            $loan->delete();
            $this->ledgerService->recalculateParty($loan);
        });
    }
}
