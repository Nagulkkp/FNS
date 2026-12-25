<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Support\AppCache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Headline statistics for the dashboard cards (cached + auto-invalidated on writes).
     */
    public function stats(): array
    {
        $todayDate     = today()->toDateString();
        $tomorrowDate  = today()->addDay()->toDateString();
        $yesterdayDate = today()->subDay()->toDateString();

        return AppCache::remember("dashboard:stats:v2:{$todayDate}", 120, function () use ($todayDate, $tomorrowDate, $yesterdayDate) {
            $customerAgg = Customer::visible()
                ->selectRaw('COUNT(*) as total_customers')
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance < 0 THEN ABS(current_balance) ELSE 0 END), 0) as youll_give')
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance > 0 THEN current_balance ELSE 0 END), 0) as youll_get')
                ->first();

            $supplierAgg = Supplier::query()
                ->selectRaw('COUNT(*) as total_suppliers')
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance < 0 THEN ABS(current_balance) ELSE 0 END), 0) as youll_give')
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance > 0 THEN current_balance ELSE 0 END), 0) as youll_get')
                ->first();

            $custGive  = (float) ($customerAgg->youll_give ?? 0);
            $custGet   = (float) ($customerAgg->youll_get ?? 0);
            $suppGive  = (float) ($supplierAgg->youll_give ?? 0);
            $suppGet   = (float) ($supplierAgg->youll_get ?? 0);
            $totalGive = round($custGive + $suppGive, 2);
            $totalGet  = round($custGet + $suppGet, 2);

            $txnAgg = Transaction::excludeHidden()
                ->active()
                ->join('ledgers as dash_ledgers', 'dash_ledgers.id', '=', 'transactions.ledger_id')
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' THEN transactions.amount ELSE 0 END), 0) as total_credit")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' AND dash_ledgers.ledger_type = 'customer' THEN transactions.amount ELSE 0 END), 0) as customer_total_credit")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' AND dash_ledgers.ledger_type = 'supplier' THEN transactions.amount ELSE 0 END), 0) as supplier_total_credit")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'debit' THEN transactions.amount ELSE 0 END), 0) as total_debit")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'payment' THEN transactions.amount ELSE 0 END), 0) as total_collection")
                ->first();

            $loanAgg = Ledger::loans()
                ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_loans")
                ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_loans")
                ->selectRaw("COALESCE(SUM(CASE WHEN status = 'active' THEN balance_amount ELSE 0 END), 0) as loan_outstanding")
                ->first();

            $dailyPaymentAgg = Transaction::query()
                ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                ->where('ledgers.is_loan', true)
                ->where('transactions.is_active', true)
                ->where('transactions.transaction_type', 'payment')
                ->where('transactions.transaction_date', '>=', $yesterdayDate)
                ->where('transactions.transaction_date', '<', $tomorrowDate)
                ->selectRaw('COALESCE(SUM(CASE WHEN transactions.transaction_date >= ? AND transactions.transaction_date < ? THEN transactions.amount ELSE 0 END), 0) as today_amt', [$todayDate, $tomorrowDate])
                ->selectRaw('COALESCE(SUM(CASE WHEN transactions.transaction_date >= ? AND transactions.transaction_date < ? THEN transactions.amount ELSE 0 END), 0) as yesterday_amt', [$yesterdayDate, $todayDate])
                ->selectRaw('COUNT(DISTINCT CASE WHEN transactions.transaction_date >= ? AND transactions.transaction_date < ? THEN ledgers.customer_id END) as today_visited', [$todayDate, $tomorrowDate])
                ->first();

            $todaysCollection     = (float) ($dailyPaymentAgg->today_amt ?? 0);
            $yesterdaysCollection = (float) ($dailyPaymentAgg->yesterday_amt ?? 0);
            $todayVisited         = (int) ($dailyPaymentAgg->today_visited ?? 0);

            $todayTarget = (int) Ledger::activeLoans()
                ->where('balance_amount', '>', 0.009)
                ->whereHas('customer', fn ($c) => $c
                    ->where('is_hidden', false)
                    ->where(fn ($q) => $q->where('has_missing_amount', false)->orWhereNull('has_missing_amount')))
                ->distinct()
                ->count('customer_id');
            $todayTarget = max($todayTarget, $todayVisited);

            $todayDistanceKm = $this->todaysTravelDistanceKm($todayDate);

            $principalSql = Ledger::effectivePrincipalSql('ledgers.');
            $todayLoanCashAgg = Ledger::query()
                ->join('customers', 'customers.id', '=', 'ledgers.customer_id')
                ->where('ledgers.is_loan', true)
                ->where('ledgers.ledger_type', 'customer')
                ->where('ledgers.status', '!=', 'inactive')
                ->where('ledgers.total_amount', '>', 0)
                ->where('customers.is_hidden', false)
                ->where('ledgers.start_date', '>=', $todayDate)
                ->where('ledgers.start_date', '<', $tomorrowDate)
                ->selectRaw("COALESCE(SUM({$principalSql}), 0) as today_principal")
                ->selectRaw('COALESCE(SUM(ledgers.discount_amount), 0) as today_discount')
                ->selectRaw('COALESCE(SUM(ledgers.referral_bonus), 0) as today_referral')
                ->first();

            $todayPrincipal  = round((float) ($todayLoanCashAgg->today_principal ?? 0), 2);
            $todayDiscount   = round((float) ($todayLoanCashAgg->today_discount ?? 0), 2);
            $todayReferral   = round((float) ($todayLoanCashAgg->today_referral ?? 0), 2);
            $todayCashGiven  = round($todayPrincipal + $todayDiscount + $todayReferral, 2);
            $todayCashInHand = round($todaysCollection - $todayCashGiven, 2);

            $incentiveAgg = Ledger::query()
                ->join('customers', 'customers.id', '=', 'ledgers.customer_id')
                ->where('ledgers.is_loan', true)
                ->where('ledgers.ledger_type', 'customer')
                ->where('ledgers.status', '!=', 'inactive')
                ->where('ledgers.total_amount', '>', 0)
                ->where('customers.is_hidden', false)
                ->selectRaw('COALESCE(SUM(ledgers.discount_amount), 0) as total_discount')
                ->selectRaw('COALESCE(SUM(ledgers.referral_bonus), 0) as total_referral')
                ->selectRaw('SUM(CASE WHEN ledgers.discount_amount > 0 THEN 1 ELSE 0 END) as discount_count')
                ->selectRaw('SUM(CASE WHEN ledgers.referral_bonus > 0 THEN 1 ELSE 0 END) as referral_count')
                ->first();

            return [
                'total_customers'         => (int) ($customerAgg->total_customers ?? 0),
                'total_suppliers'         => (int) ($supplierAgg->total_suppliers ?? 0),
                'total_credit'            => (float) ($txnAgg->total_credit ?? 0),
                'customer_total_credit'   => (float) ($txnAgg->customer_total_credit ?? 0),
                'supplier_total_credit'   => (float) ($txnAgg->supplier_total_credit ?? 0),
                'total_debit'             => (float) ($txnAgg->total_debit ?? 0),
                'total_collection'        => (float) ($txnAgg->total_collection ?? 0),
                'outstanding_balance'     => round($totalGet - $totalGive, 2),
                'youll_give'              => $totalGive,
                'youll_get'               => $totalGet,
                'customer_youll_give'     => $custGive,
                'customer_youll_get'      => $custGet,
                'supplier_youll_give'     => $suppGive,
                'supplier_youll_get'      => $suppGet,

                // Loan-collection & progress metrics
                'active_loans'            => (int) ($loanAgg->active_loans ?? 0),
                'completed_loans'         => (int) ($loanAgg->completed_loans ?? 0),
                'loan_outstanding'        => (float) ($loanAgg->loan_outstanding ?? 0),
                'todays_collection'       => $todaysCollection,
                'yesterdays_collection'   => $yesterdaysCollection,
                'today_visited_customers' => $todayVisited,
                'today_target_customers'  => $todayTarget,
                'today_distance_km'       => $todayDistanceKm,

                // Cash-in-hand & non-loan incentive outflows
                'today_principal_given'   => $todayPrincipal,
                'today_discount_given'    => $todayDiscount,
                'today_referral_bonus'    => $todayReferral,
                'today_cash_given'        => $todayCashGiven,
                'today_cash_in_hand'      => $todayCashInHand,
                'total_discount_given'    => round((float) ($incentiveAgg->total_discount ?? 0), 2),
                'total_referral_bonus'    => round((float) ($incentiveAgg->total_referral ?? 0), 2),
                'discount_loans_count'    => (int) ($incentiveAgg->discount_count ?? 0),
                'referral_loans_count'    => (int) ($incentiveAgg->referral_count ?? 0),
            ];
        });
    }

    /**
     * Lightweight Haversine travel distance across today's chronological GPS stops.
     */
    private function todaysTravelDistanceKm(string $todayDate): float
    {
        $coords = Transaction::query()
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->join('customers', 'customers.id', '=', 'ledgers.customer_id')
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'payment')
            ->where('customers.is_hidden', false)
            ->where('transactions.transaction_date', $todayDate)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('transactions.collector_lat')
                        ->whereNotNull('transactions.collector_lng');
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('customers.latitude')
                        ->whereNotNull('customers.longitude');
                });
            })
            ->orderByRaw('COALESCE(transactions.collected_at, transactions.created_at) asc')
            ->orderBy('transactions.id')
            ->get([
                'customers.id as customer_id',
                DB::raw('CASE WHEN transactions.collector_lat IS NOT NULL AND transactions.collector_lng IS NOT NULL THEN transactions.collector_lat ELSE customers.latitude END as latitude'),
                DB::raw('CASE WHEN transactions.collector_lat IS NOT NULL AND transactions.collector_lng IS NOT NULL THEN transactions.collector_lng ELSE customers.longitude END as longitude'),
            ]);

        $prev = null;
        $prevCustId = null;
        $km = 0.0;

        foreach ($coords as $row) {
            if ($prevCustId === $row->customer_id) {
                continue;
            }
            $lat = (float) $row->latitude;
            $lng = (float) $row->longitude;
            if ($prev !== null) {
                $dLat = deg2rad($lat - $prev[0]);
                $dLng = deg2rad($lng - $prev[1]);
                $a = sin($dLat / 2) ** 2 + cos(deg2rad($prev[0])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
                $km += 6371.0 * (2 * atan2(sqrt($a), sqrt(1 - $a)));
            }
            $prev = [$lat, $lng];
            $prevCustId = $row->customer_id;
        }

        return round($km, 2);
    }

    /**
     * Monthly totals (last 12 months) for credit, debit and collection charts.
     */
    public function monthlyChart(): array
    {
        $ymKey = now()->format('Y-m');

        return AppCache::remember("dashboard:chart:{$ymKey}", 300, function () {
            $start = now()->copy()->subMonths(11)->startOfMonth();
            $driver = DB::connection()->getDriverName();
            $ymExpr = match ($driver) {
                'sqlite' => "strftime('%Y-%m', transaction_date)",
                'pgsql'  => "TO_CHAR(transaction_date, 'YYYY-MM')",
                default  => "DATE_FORMAT(transaction_date, '%Y-%m')",
            };

            $data = Transaction::query()
                ->excludeHidden()
                ->where('is_active', true)
                ->where('transaction_date', '>=', $start->toDateString())
                ->selectRaw("{$ymExpr} as ym")
                ->selectRaw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credit")
                ->selectRaw("SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debit")
                ->selectRaw("SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END) as payment")
                ->groupBy('ym')
                ->get()
                ->keyBy('ym');

            $labels = [];
            $credit = [];
            $debit = [];
            $collection = [];

            for ($i = 0; $i < 12; $i++) {
                $month = $start->copy()->addMonths($i);
                $key = $month->format('Y-m');
                $labels[] = $month->format('M Y');
                $credit[] = round((float) ($data[$key]->credit ?? 0), 2);
                $debit[] = round((float) ($data[$key]->debit ?? 0), 2);
                $collection[] = round((float) ($data[$key]->payment ?? 0), 2);
            }

            return compact('labels', 'credit', 'debit', 'collection');
        });
    }

    /**
     * Recent transactions for the dashboard feed (cached IDs avoid expensive active/hidden joins).
     */
    public function recentTransactions(int $limit = 8)
    {
        $ids = AppCache::remember("dashboard:recent_ids:v2:{$limit}", 120, function () use ($limit) {
            return Transaction::query()
                ->excludeHidden()
                ->active()
                ->latest()
                ->limit($limit)
                ->pluck('id')
                ->all();
        });

        if (empty($ids)) {
            return collect();
        }

        $byId = Transaction::with('ledger.customer', 'ledger.supplier')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $txns = collect($ids)->map(fn ($id) => $byId->get($id))->filter()->values();

        $areasById = Area::allOrdered()->keyBy('id');
        foreach ($txns as $txn) {
            $cust = $txn->ledger?->customer;
            if ($cust) {
                $cust->setRelation('area', $cust->area_id ? $areasById->get($cust->area_id) : null);
            }
        }

        return $txns;
    }

    /**
     * Top active loans that are due today or past due, for the dashboard
     * quick-action collection widget (cached IDs + nextDue map; plain arrays only).
     */
    public function dueLoans(int $limit = 6)
    {
        $todayStr = today()->toDateString();

        $meta = AppCache::remember("dashboard:due_meta:v2:{$todayStr}:{$limit}", 120, function () use ($todayStr, $limit) {
            $loans = Ledger::activeLoans()
                ->with('customer:id,is_hidden,has_missing_amount')
                ->where('balance_amount', '>', 0.009)
                ->whereHas('customer', fn ($c) => $c
                    ->where('is_hidden', false)
                    ->where(fn ($q) => $q->where('has_missing_amount', false)->orWhereNull('has_missing_amount')))
                ->get(['id', 'customer_id', 'is_loan', 'status', 'collection_type', 'balance_amount', 'start_date', 'due_date']);

            if ($loans->isEmpty()) {
                return ['ids' => [], 'next_due' => []];
            }

            $nextDue = Ledger::nextDueDatesFor($loans);

            $picked = $loans
                ->filter(function ($l) use ($nextDue, $todayStr) {
                    $due = $nextDue[$l->id] ?? null;

                    return ($due && $due <= $todayStr) || $l->isOverdue();
                })
                ->sortBy([
                    fn ($a, $b) => ($b->isOverdue() ? 1 : 0) <=> ($a->isOverdue() ? 1 : 0),
                    fn ($a, $b) => strcmp($nextDue[$a->id] ?? '9999-12-31', $nextDue[$b->id] ?? '9999-12-31'),
                ])
                ->take($limit)
                ->values();

            $pickedIds = $picked->pluck('id')->all();
            $pickedDue = [];
            foreach ($pickedIds as $id) {
                $pickedDue[$id] = $nextDue[$id] ?? null;
            }

            return ['ids' => $pickedIds, 'next_due' => $pickedDue];
        });

        $ids = $meta['ids'] ?? [];
        if (empty($ids)) {
            return collect();
        }

        $nextDue   = $meta['next_due'] ?? [];
        $areasById = Area::allOrdered()->keyBy('id');
        $byId      = Ledger::with('customer:id,name,phone,area_id,latitude,longitude,status,is_hidden,has_missing_amount')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(function ($id) use ($byId, $areasById, $nextDue) {
                $l = $byId->get($id);
                if (! $l) {
                    return null;
                }
                if ($l->customer) {
                    $l->customer->setRelation('area', $l->customer->area_id ? $areasById->get($l->customer->area_id) : null);
                }
                $l->next_due_date = $nextDue[$id] ?? null;

                return $l;
            })
            ->filter()
            ->values();
    }
}
