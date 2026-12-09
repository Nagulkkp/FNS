<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Headline statistics for the dashboard cards (consolidated aggregate queries).
     */
    public function stats(): array
    {
        $customerAgg = Customer::visible()
            ->selectRaw('COUNT(*) as total_customers')
            ->selectRaw('COALESCE(SUM(current_balance), 0) as outstanding_balance')
            ->selectRaw('COALESCE(SUM(CASE WHEN current_balance < 0 THEN ABS(current_balance) ELSE 0 END), 0) as youll_give')
            ->selectRaw('COALESCE(SUM(CASE WHEN current_balance > 0 THEN current_balance ELSE 0 END), 0) as youll_get')
            ->first();

        $txnAgg = Transaction::excludeHidden()
            ->active()
            ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END), 0) as total_credit")
            ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END), 0) as total_debit")
            ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END), 0) as total_collection")
            ->first();

        $loanAgg = Ledger::loans()
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_loans")
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_loans")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'active' THEN balance_amount ELSE 0 END), 0) as loan_outstanding")
            ->first();

        $todaysCollection = (float) Transaction::query()
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->where('ledgers.is_loan', true)
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'payment')
            ->whereDate('transactions.transaction_date', today())
            ->sum('transactions.amount');

        return [
            'total_customers'    => (int) ($customerAgg->total_customers ?? 0),
            'total_suppliers'    => Supplier::count(),
            'total_credit'       => (float) ($txnAgg->total_credit ?? 0),
            'total_debit'        => (float) ($txnAgg->total_debit ?? 0),
            'total_collection'   => (float) ($txnAgg->total_collection ?? 0),
            'outstanding_balance'=> (float) ($customerAgg->outstanding_balance ?? 0),
            'youll_give'         => (float) ($customerAgg->youll_give ?? 0),
            'youll_get'          => (float) ($customerAgg->youll_get ?? 0),

            // Loan-collection metrics
            'active_loans'       => (int) ($loanAgg->active_loans ?? 0),
            'completed_loans'    => (int) ($loanAgg->completed_loans ?? 0),
            'loan_outstanding'   => (float) ($loanAgg->loan_outstanding ?? 0),
            'todays_collection'  => $todaysCollection,
        ];
    }

    /**
     * Monthly totals (last 12 months) for credit, debit and collection charts.
     */
    public function monthlyChart(): array
    {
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
    }

    /**
     * Recent transactions for the dashboard feed.
     */
    public function recentTransactions(int $limit = 8)
    {
        $txns = Transaction::with('ledger.customer', 'ledger.supplier')
            ->excludeHidden()
            ->active()
            ->latest()
            ->limit($limit)
            ->get();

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
     * quick-action collection widget.
     */
    public function dueLoans(int $limit = 6)
    {
        $loans = Ledger::activeLoans()
            ->with('customer')
            ->where('balance_amount', '>', 0.009)
            ->whereHas('customer', fn ($c) => $c
                ->where('is_hidden', false)
                ->where(fn ($q) => $q->where('has_missing_amount', false)->orWhereNull('has_missing_amount')))
            ->get();

        if ($loans->isEmpty()) {
            return collect();
        }

        $nextDue   = Ledger::nextDueDatesFor($loans);
        $todayStr  = today()->toDateString();
        $areasById = Area::allOrdered()->keyBy('id');

        return $loans
            ->filter(function ($l) use ($nextDue, $todayStr) {
                $due = $nextDue[$l->id] ?? null;

                return ($due && $due <= $todayStr) || $l->isOverdue();
            })
            ->sortBy([
                fn ($a, $b) => ($b->isOverdue() ? 1 : 0) <=> ($a->isOverdue() ? 1 : 0),
                fn ($a, $b) => strcmp($nextDue[$a->id] ?? '9999-12-31', $nextDue[$b->id] ?? '9999-12-31'),
            ])
            ->take($limit)
            ->values()
            ->each(function ($l) use ($areasById, $nextDue) {
                if ($l->customer) {
                    $l->customer->setRelation('area', $l->customer->area_id ? $areasById->get($l->customer->area_id) : null);
                }
                $l->next_due_date = $nextDue[$l->id] ?? null;
            });
    }
}
