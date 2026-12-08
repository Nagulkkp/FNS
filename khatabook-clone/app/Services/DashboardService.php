<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * Headline statistics for the dashboard cards.
     */
    public function stats(): array
    {
        return [
            'total_customers'    => Customer::visible()->count(),
            'total_suppliers'    => Supplier::count(),
            'total_credit'       => (float) Transaction::excludeHidden()->active()->where('transaction_type', 'credit')->sum('amount'),
            'total_debit'        => (float) Transaction::excludeHidden()->active()->where('transaction_type', 'debit')->sum('amount'),
            'total_collection'   => (float) Transaction::excludeHidden()->active()->where('transaction_type', 'payment')->sum('amount'),
            'outstanding_balance'=> (float) Customer::visible()->sum('current_balance'),
            'youll_give'         => abs((float) Customer::visible()->where('current_balance', '<', 0)->sum('current_balance')),
            'youll_get'          => (float) Customer::visible()->where('current_balance', '>', 0)->sum('current_balance'),

            // Loan-collection metrics
            'active_loans'       => Ledger::activeLoans()->count(),
            'completed_loans'    => Ledger::loans()->where('status', 'completed')->count(),
            'loan_outstanding'   => (float) Ledger::activeLoans()->sum('balance_amount'),
            'todays_collection'  => (float) Transaction::query()
                ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                ->where('ledgers.is_loan', true)
                ->where('transactions.is_active', true)
                ->where('transactions.transaction_type', 'payment')
                ->whereDate('transactions.transaction_date', today())
                ->sum('transactions.amount'),
        ];
    }

    /**
     * Monthly totals (last 12 months) for credit, debit and collection charts.
     */
    public function monthlyChart(): array
    {
        $start = now()->copy()->subMonths(11)->startOfMonth();

        $data = Transaction::query()
            ->where('is_active', true)
            ->where('transaction_date', '>=', $start->toDateString())
            ->selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') as ym")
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
        return Transaction::with('ledger.customer.area', 'ledger.supplier')
            ->excludeHidden()
            ->active()
            ->latest()
            ->limit($limit)
            ->get();
    }
}
