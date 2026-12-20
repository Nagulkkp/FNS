<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Support\AppCache;
use Illuminate\Support\Carbon;

class ReportService
{
    public function __construct(private ?LedgerService $ledgerService = null)
    {
        $this->ledgerService ??= app(LedgerService::class);
    }

    /**
     * Resolve a [from, to] date range from a named period or custom dates.
     */
    public function resolveRange(?string $period, ?string $from, ?string $to): array
    {
        return match ($period) {
            'daily' => [today(), today()],
            'weekly' => [today()->startOfWeek(), today()->endOfWeek()],
            'monthly' => [today()->startOfMonth(), today()->endOfMonth()],
            'custom' => [
                $from ? Carbon::parse($from) : today()->startOfMonth(),
                $to ? Carbon::parse($to) : today(),
            ],
            default => [today()->startOfMonth(), today()->endOfMonth()],
        };
    }

    /**
     * Build a full report payload for the given range (cached with O(1) write invalidation).
     */
    public function generate(
        ?string $period,
        ?string $from,
        ?string $to,
        ?int $areaId = null,
        ?string $incentiveType = null,
        ?int $customerId = null,
        ?string $sortDir = 'desc',
    ): array {
        [$start, $end] = $this->resolveRange($period, $from, $to);
        $fromStr    = $start->toDateString();
        $toStr      = $end->toDateString();
        $toNextStr  = $end->copy()->addDay()->toDateString();
        $pKey       = $period ?? 'monthly';
        $incKey     = in_array($incentiveType, ['discount', 'referral', 'any'], true) ? $incentiveType : 'all';
        $dir        = strtolower((string) $sortDir) === 'asc' ? 'asc' : 'desc';

        $query = Transaction::with(['ledger.customer', 'ledger.supplier', 'ledger.referrerCustomer'])
            ->excludeHidden()
            ->active()
            ->where('transaction_date', '>=', $fromStr)
            ->where('transaction_date', '<', $toNextStr)
            ->when($areaId, fn ($q) => $q->whereHas('ledger.customer', fn ($c) => $c->where('area_id', $areaId)))
            ->when($customerId, fn ($q) => $q->whereHas('ledger', fn ($l) => $l->where('customer_id', $customerId)))
            ->when($incKey === 'discount', fn ($q) => $q->whereHas('ledger', fn ($l) => $l->where('discount_amount', '>', 0)))
            ->when($incKey === 'referral', fn ($q) => $q->whereHas('ledger', fn ($l) => $l->where('referral_bonus', '>', 0)))
            ->when($incKey === 'any', fn ($q) => $q->whereHas('ledger', fn ($l) => $l->where(fn ($w) => $w->where('discount_amount', '>', 0)->orWhere('referral_bonus', '>', 0))));

        $transactions = (clone $query)
            ->select([
                'transactions.id', 'transactions.ledger_id', 'transactions.transaction_no',
                'transactions.transaction_type', 'transactions.amount', 'transactions.payment_method',
                'transactions.transaction_date', 'transactions.collected_at', 'transactions.created_at',
                'transactions.collector_lat', 'transactions.collector_lng',
                'transactions.note', 'transactions.is_active',
            ])
            ->orderBy('transaction_date', $dir)
            ->orderBy('id', $dir)
            ->get();

        $areasById = Area::allOrdered()->keyBy('id');
        foreach ($transactions as $txn) {
            $cust = $txn->ledger?->customer;
            if ($cust) {
                $cust->setRelation('area', $cust->area_id ? $areasById->get($cust->area_id) : null);
            }
        }

        $cacheSuffix = "{$pKey}:{$fromStr}:{$toStr}:" . ($areaId ?? 'all') . ":{$incKey}:" . ($customerId ?? 'all');

        $totals = AppCache::remember("report:totals:v3:{$cacheSuffix}", 120, function () use ($query) {
            $row = (clone $query)
                ->join('ledgers as rep_ledgers', 'rep_ledgers.id', '=', 'transactions.ledger_id')
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' THEN transactions.amount ELSE 0 END), 0) as credit_total")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' AND rep_ledgers.ledger_type = 'customer' THEN transactions.amount ELSE 0 END), 0) as customer_credit_total")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' AND rep_ledgers.ledger_type = 'supplier' THEN transactions.amount ELSE 0 END), 0) as supplier_credit_total")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'debit' THEN transactions.amount ELSE 0 END), 0) as debit_total")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'payment' THEN transactions.amount ELSE 0 END), 0) as collection_total")
                ->first();

            return [
                'credit_total'          => (float) ($row->credit_total ?? 0),
                'customer_credit_total' => (float) ($row->customer_credit_total ?? 0),
                'supplier_credit_total' => (float) ($row->supplier_credit_total ?? 0),
                'debit_total'           => (float) ($row->debit_total ?? 0),
                'collection_total'      => (float) ($row->collection_total ?? 0),
            ];
        });

        // Loan cash-out & incentive breakdown for loans started in this period.
        $loanCashBase = Ledger::query()
            ->join('customers', 'customers.id', '=', 'ledgers.customer_id')
            ->where('ledgers.is_loan', true)
            ->where('ledgers.ledger_type', 'customer')
            ->where('ledgers.status', '!=', 'inactive')
            ->where('ledgers.total_amount', '>', 0)
            ->where('customers.is_hidden', false)
            ->where('ledgers.start_date', '>=', $fromStr)
            ->where('ledgers.start_date', '<', $toNextStr)
            ->when($areaId, fn ($q) => $q->where('customers.area_id', $areaId))
            ->when($customerId, fn ($q) => $q->where(fn ($w) => $w
                ->where('ledgers.customer_id', $customerId)
                ->orWhere('ledgers.referral_customer_id', $customerId)))
            ->when($incKey === 'discount', fn ($q) => $q->where('ledgers.discount_amount', '>', 0))
            ->when($incKey === 'referral', fn ($q) => $q->where('ledgers.referral_bonus', '>', 0))
            ->when($incKey === 'any', fn ($q) => $q->where(fn ($w) => $w->where('ledgers.discount_amount', '>', 0)->orWhere('ledgers.referral_bonus', '>', 0)));

        $principalSql = Ledger::effectivePrincipalSql('ledgers.');
        $loanCashAgg = AppCache::remember("report:loancash:v1:{$cacheSuffix}", 120, function () use ($loanCashBase, $principalSql) {
            $row = (clone $loanCashBase)
                ->selectRaw("COALESCE(SUM({$principalSql}), 0) as actual_principal_total")
                ->selectRaw('COALESCE(SUM(ledgers.discount_amount), 0) as discount_total')
                ->selectRaw('COALESCE(SUM(ledgers.referral_bonus), 0) as referral_total')
                ->selectRaw('SUM(CASE WHEN ledgers.discount_amount > 0 THEN 1 ELSE 0 END) as discount_count')
                ->selectRaw('SUM(CASE WHEN ledgers.referral_bonus > 0 THEN 1 ELSE 0 END) as referral_count')
                ->first();

            return [
                'actual_principal_total' => round((float) ($row->actual_principal_total ?? 0), 2),
                'discount_total'         => round((float) ($row->discount_total ?? 0), 2),
                'referral_total'         => round((float) ($row->referral_total ?? 0), 2),
                'discount_count'         => (int) ($row->discount_count ?? 0),
                'referral_count'         => (int) ($row->referral_count ?? 0),
            ];
        });

        $incentiveLoans = Ledger::query()
            ->with(['customer', 'referrerCustomer'])
            ->where('is_loan', true)
            ->where('ledger_type', 'customer')
            ->where('status', '!=', 'inactive')
            ->where('total_amount', '>', 0)
            ->whereHas('customer', fn ($c) => $c->where('is_hidden', false)
                ->when($areaId, fn ($a) => $a->where('area_id', $areaId)))
            ->where('start_date', '>=', $fromStr)
            ->where('start_date', '<', $toNextStr)
            ->when($customerId, fn ($q) => $q->where(fn ($w) => $w
                ->where('customer_id', $customerId)
                ->orWhere('referral_customer_id', $customerId)))
            ->when($incKey === 'discount', fn ($q) => $q->where('discount_amount', '>', 0))
            ->when($incKey === 'referral', fn ($q) => $q->where('referral_bonus', '>', 0))
            ->when(! in_array($incKey, ['discount', 'referral'], true), fn ($q) => $q->where(fn ($w) => $w
                ->where('discount_amount', '>', 0)
                ->orWhere('referral_bonus', '>', 0)))
            ->orderBy('start_date', $dir)
            ->orderBy('id', $dir)
            ->get();

        foreach ($incentiveLoans as $loan) {
            if ($loan->customer) {
                $loan->customer->setRelation('area', $loan->customer->area_id ? $areasById->get($loan->customer->area_id) : null);
            }
        }

        $creditTotal          = $totals['credit_total'];
        $debitTotal           = $totals['debit_total'];
        $collectionTotal      = $totals['collection_total'];
        $balanceTotal         = $creditTotal - $debitTotal - $collectionTotal;
        $actualPrincipalTotal = $loanCashAgg['actual_principal_total'];
        $discountTotal        = $loanCashAgg['discount_total'];
        $referralTotal        = $loanCashAgg['referral_total'];
        $actualCashGivenTotal = round($actualPrincipalTotal + $discountTotal + $referralTotal, 2);
        $cashInHandTotal      = round($collectionTotal - $actualCashGivenTotal, 2);
        $entryBalanceMap      = $this->ledgerService->entryBalanceMap($transactions);

        return [
            'period'                 => $pKey,
            'from'                   => $fromStr,
            'to'                     => $toStr,
            'sort_dir'               => $dir,
            'incentive_type'         => $incKey,
            'customer_id'            => $customerId,
            'transactions'           => $transactions,
            'incentive_loans'        => $incentiveLoans,
            'entry_balance_map'      => $entryBalanceMap,
            'credit_total'           => $creditTotal,
            'customer_credit_total'  => (float) ($totals['customer_credit_total'] ?? 0),
            'supplier_credit_total'  => (float) ($totals['supplier_credit_total'] ?? 0),
            'debit_total'            => $debitTotal,
            'collection_total'       => $collectionTotal,
            'balance_total'          => $balanceTotal,
            'actual_principal_total' => $actualPrincipalTotal,
            'discount_total'         => $discountTotal,
            'referral_total'         => $referralTotal,
            'discount_count'         => $loanCashAgg['discount_count'],
            'referral_count'         => $loanCashAgg['referral_count'],
            'actual_cash_given_total'=> $actualCashGivenTotal,
            'cash_in_hand_total'     => $cashInHandTotal,
        ];
    }
}
