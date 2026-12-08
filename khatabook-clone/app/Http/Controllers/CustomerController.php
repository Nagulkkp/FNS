<?php

namespace App\Http\Controllers;

use App\Exports\CustomerProfitExport;
use App\Http\Requests\CustomerRequest;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\CustomerRatingService;
use App\Services\LedgerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class CustomerController extends Controller
{
    public function __construct(
        private LedgerService $ledgerService,
        private CustomerRatingService $ratingService,
    ) {}

    public function index(Request $request)
    {
        $sortBy     = $request->input('sort_by', '');
        $sortDir    = $request->input('sort_dir', 'asc');
        $showHidden = $request->boolean('show_hidden');
        $hiddenOnly = $request->boolean('hidden_only');

        $query = Customer::with('area')
            ->select('customers.*')
            ->addSelect([
                'last_txn_at' => Transaction::select('transactions.created_at')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true)
                    ->orderByDesc('transactions.created_at')
                    ->limit(1),
                'last_txn_no' => Transaction::select('transaction_no')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true)
                    ->orderByDesc('transactions.created_at')
                    ->limit(1),
                'last_txn_type' => Transaction::select('transaction_type')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true)
                    ->orderByDesc('transactions.created_at')
                    ->limit(1),
                'last_payment_method' => Transaction::select('payment_method')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true)
                    ->orderByDesc('transactions.created_at')
                    ->limit(1),
                'last_txn_amount' => Transaction::select('amount')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true)
                    ->orderByDesc('transactions.created_at')
                    ->limit(1),
                'total_given' => Transaction::selectRaw('COALESCE(SUM(amount), 0)')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true)
                    ->where('transactions.transaction_type', 'credit'),
                'total_collected' => Transaction::selectRaw('COALESCE(SUM(amount), 0)')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true)
                    ->where('transactions.transaction_type', 'payment'),
            ])
            ->search($request->input('search'))
            ->when($hiddenOnly, fn ($q) => $q->where('is_hidden', true))
            ->when(! $hiddenOnly && ! $showHidden, fn ($q) => $q->visible())
            ->when($request->filled('status'), fn ($q) => $q->where('customers.status', $request->status))
            ->when(! $request->filled('status') && ! $request->boolean('show_inactive'),
                fn ($q) => $q->where('customers.status', 'active'))
            ->when($request->filled('area_id'), fn ($q) => $q->where('customers.area_id', $request->area_id))
            ->when($request->boolean('missing'), fn ($q) => $q->where('customers.has_missing_amount', true));

        // Balance filter
        match ($request->input('filter')) {
            'give'    => $query->where('current_balance', '<', 0),
            'get'     => $query->where('current_balance', '>', 0),
            'settled' => $query->whereRaw('ABS(current_balance) < 0.01'),
            default   => null,
        };

        // Sorting
        match ($sortBy) {
            'name'         => $query->orderBy('customers.name', $sortDir),
            'balance'      => $query->orderBy('current_balance', $sortDir),
            'balance_desc' => $query->orderByDesc('current_balance'),
            'balance_asc'  => $query->orderBy('current_balance'),
            'phone'        => $query->orderBy('customers.phone', $sortDir),
            default        => $query->orderByDesc('last_txn_at'),
        };

        $customers = $query->paginate(per_page())->withQueryString();

        $customerIds = $customers->pluck('id')->all();
        $returnPercentages = $this->computeReturnPercentages($customerIds);
        $ratings = $this->ratingService->byIds($customerIds);

        // Filter-aware totals: same visibility/area/missing/search filters as main list
        $totalsBase = Customer::query()
            ->when($hiddenOnly, fn ($q) => $q->where('is_hidden', true))
            ->when(! $hiddenOnly && ! $showHidden, fn ($q) => $q->visible())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when(! $request->filled('status') && ! $request->boolean('show_inactive'),
                fn ($q) => $q->where('status', 'active'))
            ->when($request->filled('area_id'), fn ($q) => $q->where('area_id', $request->area_id))
            ->when($request->boolean('missing'), fn ($q) => $q->where('has_missing_amount', true))
            ->search($request->input('search'));

        $youllGiveTotal = abs((float) (clone $totalsBase)->where('current_balance', '<', 0)->sum('current_balance'));
        $youllGetTotal  = (float) (clone $totalsBase)->where('current_balance', '>', 0)->sum('current_balance');

        // AJAX (filter / search / pagination) — return only the pieces that change.
        if ($request->ajax()) {
            return response()->json([
                'list'       => view('customers._items', compact('customers', 'returnPercentages', 'ratings'))->render(),
                'pagination' => \Illuminate\Support\Facades\Blade::render(
                    '<x-pagination :paginator="$paginator" label="customers" />',
                    ['paginator' => $customers]
                ),
                'youllGive'  => money($youllGiveTotal),
                'youllGet'   => money($youllGetTotal),
                'total'      => $customers->total(),
            ]);
        }

        $areas = Area::ordered()->get();

        return view('customers.index', compact('customers', 'areas', 'youllGiveTotal', 'youllGetTotal', 'returnPercentages', 'ratings', 'showHidden', 'hiddenOnly'));
    }

    private function computeReturnPercentages(array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }

        $txns = Transaction::join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->whereIn('ledgers.customer_id', $customerIds)
            ->where('transactions.is_active', true)
            ->whereIn('transactions.transaction_type', ['credit', 'payment'])
            ->select('ledgers.customer_id', 'transactions.transaction_type', 'transactions.transaction_date', 'transactions.amount')
            ->orderBy('transactions.transaction_date')
            ->get()
            ->groupBy('customer_id');

        $result = [];
        foreach ($customerIds as $cid) {
            $customerTxns = $txns->get($cid, collect());
            $credits  = $customerTxns->where('transaction_type', 'credit')->sortBy('transaction_date')->values();
            $payments = $customerTxns->where('transaction_type', 'payment')->sortBy('transaction_date')->values();

            if ($credits->isEmpty()) {
                $result[$cid] = null;
                continue;
            }

            if ($payments->isEmpty()) {
                $result[$cid] = 0;
                continue;
            }

            $totalDays = 0;
            $count     = 0;

            foreach ($payments as $payment) {
                $payDate = Carbon::parse($payment->transaction_date);
                $prior   = $credits->filter(
                    fn ($c) => Carbon::parse($c->transaction_date)->lte($payDate)
                )->last();

                if ($prior) {
                    $totalDays += Carbon::parse($prior->transaction_date)->diffInDays($payDate);
                    $count++;
                }
            }

            if ($count === 0) {
                $result[$cid] = 0;
                continue;
            }

            $avgDays      = $totalDays / $count;
            $pct          = $avgDays <= 100 ? 100 : (int) round(100 * 100 / $avgDays);
            $result[$cid] = max(0, min(100, $pct));
        }

        return $result;
    }

    public function create()
    {
        $areas = Area::ordered()->get();
        return view('customers.create', compact('areas'));
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $opening = (float) ($data['opening_balance'] ?? 0);

        $customer = DB::transaction(function () use ($data, $opening, $request) {
            $customer = Customer::create([
                ...$data,
                'customer_code'      => $this->generateCode(),
                'opening_balance'    => $opening,
                'current_balance'    => $opening,
                'has_missing_amount' => $request->boolean('has_missing_amount'),
                'created_by'         => auth()->id(),
            ]);

            // Always provision a primary ledger for the customer.
            $this->ledgerService->primaryLedgerFor('customer', $customer->id);

            return $customer;
        });

        return redirect()->route('customers.show', $customer)
            ->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['ledgers.transactions' => fn ($q) => $q->where('is_active', true)->latest('transaction_date')->latest('id')]);

        // All active transactions — filtered client-side by loan tab, no pagination
        $transactions = $customer->transactions()
            ->where('transactions.is_active', true)
            ->with('ledger')
            ->latest('transaction_date')
            ->latest('id')
            ->get();

        $inactiveCount = $customer->transactions()->where('transactions.is_active', false)->count();

        $rating = $this->ratingService->for($customer);

        // Loan accounts (newest first) for the per-loan remaining-balance list.
        $loans = $customer->ledgers()
            ->loans()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $defaultLoanId  = $loans->first()?->id ?? 'all';
        $plMap          = collect($rating['per_loan'] ?? [])->keyBy('ledger_no');
        $currentBalance = $customer->calculatedBalance();
        $refDays        = !empty($rating['per_loan']) ? max(array_column($rating['per_loan'], 'period_days')) : 100;

        $totalLent = $loans->sum(fn ($l) => (float) ($l->principal_amount > 0 ? $l->principal_amount : $l->total_amount * 0.8));
        $totalCollected   = (float) $loans->sum('paid_amount');
        $totalOutstanding = (float) $loans->sum('balance_amount');

        $loanSummary = [
            'total_lent'        => $totalLent,
            'total_collected'   => $totalCollected,
            'total_outstanding' => $totalOutstanding,
            'profit'            => $totalCollected - $totalLent,
        ];

        return view('customers.show', compact('customer', 'transactions', 'inactiveCount', 'rating', 'loans', 'defaultLoanId', 'plMap', 'currentBalance', 'refDays', 'loanSummary'));
    }

    /**
     * List a customer's inactive (excluded) transactions.
     */
    public function inactiveTransactions(Customer $customer)
    {
        $transactions = $customer->transactions()
            ->where('transactions.is_active', false)
            ->with('ledger')
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(per_page())
            ->withQueryString();

        return view('customers.inactive_transactions', compact('customer', 'transactions'));
    }

    /**
     * Toggle a customer between active and inactive.
     */
    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $customer->status = $customer->status === 'active' ? 'inactive' : 'active';
        $customer->save();

        $label = $customer->status === 'active' ? 'activated' : 'marked inactive';

        return back()->with('success', "{$customer->name} has been {$label}.");
    }

    public function edit(Customer $customer)
    {
        $areas = Area::ordered()->get();
        return view('customers.edit', compact('customer', 'areas'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($customer, $data, $request) {
            $oldOpening = (float) $customer->opening_balance;
            $newOpening = (float) ($data['opening_balance'] ?? 0);

            $customer->update([
                ...$data,
                'has_missing_amount' => $request->boolean('has_missing_amount'),
            ]);

            // Adjust current balance for any change in opening balance.
            $customer->current_balance = (float) $customer->current_balance + ($newOpening - $oldOpening);
            $customer->opening_balance = $newOpening;
            $customer->save();
        });

        return redirect()->route('customers.show', $customer)
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    public function transactionsPanel(Customer $customer)
    {
        $customer->load('area');

        // Load all transactions in chronological order to compute running balance
        $allTxns = $customer->transactions()
            ->where('transactions.is_active', true)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $runningBalance = (float) $customer->opening_balance;
        $balanceMap     = [];
        foreach ($allTxns as $txn) {
            if ($txn->transaction_type === 'credit') {
                $runningBalance += (float) $txn->amount;
            } else {
                $runningBalance -= (float) $txn->amount;
            }
            $balanceMap[$txn->id] = round($runningBalance, 2);
        }

        // Display newest first — full history
        $transactions = $allTxns->reverse()->values();

        return view('customers.panel', compact('customer', 'transactions', 'balanceMap'));
    }

    public function toggleHidden(Customer $customer): RedirectResponse
    {
        $customer->update(['is_hidden' => ! $customer->is_hidden]);

        $label = $customer->is_hidden ? 'hidden from all views' : 'visible in all views';

        return back()->with('success', "{$customer->name} is now {$label}.");
    }

    public function bulkToggleHidden(Request $request): RedirectResponse
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        if (empty($ids)) {
            return back()->with('error', 'No customers selected.');
        }

        Customer::whereIn('id', $ids)->update(['is_hidden' => true]);

        return back()->with('success', count($ids) . ' customer(s) hidden successfully.');
    }

    public function report(Request $request)
    {
        $query = $this->reportQuery($request);

        $customers = $query->orderBy('name')->paginate(per_page())->withQueryString();

        $ratings = $this->ratingService->byIds($customers->pluck('id')->all());

        $areas     = Area::ordered()->get();
        $referrers = Customer::whereNotNull('referred_by')
                        ->distinct()->pluck('referred_by')->sort()->values();

        $profitSql = 'SUM(paid_amount) - SUM(CASE WHEN principal_amount > 0 THEN principal_amount ELSE total_amount * 0.8 END)';

        $stats = [
            'nill'       => Customer::where('has_missing_amount', true)->count(),
            'profitable' => DB::table('ledgers')
                            ->selectRaw('customer_id')
                            ->where('is_loan', true)
                            ->groupBy('customer_id')
                            ->havingRaw("{$profitSql} > 0")
                            ->get()->count(),
            'loss'       => DB::table('ledgers')
                            ->selectRaw('customer_id')
                            ->where('is_loan', true)
                            ->groupBy('customer_id')
                            ->havingRaw("{$profitSql} <= 0")
                            ->get()->count(),
        ];

        return view('customers.report', compact('customers', 'areas', 'referrers', 'stats', 'ratings'));
    }

    /**
     * Stream matching customers as CSV with profit columns.
     */
    public function reportExport(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $customers = $this->reportQuery($request)->orderBy('name')->get();
        $ratings   = $this->ratingService->byIds($customers->pluck('id')->all());

        $filename = 'customer-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($customers, $ratings) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Code', 'Name', 'Area', 'Phone', 'Referred By',
                'Total Lent', 'Total Collected', 'Profit / Loss',
                'Rating %', 'Rating', 'Recommended Limit', 'Outstanding',
                'Avg Repayment (days)', 'Completed Loans', 'Active Loans',
            ]);
            foreach ($customers as $c) {
                $r = $ratings[$c->id] ?? [];
                fputcsv($out, [
                    $c->customer_code,
                    party_name($c),
                    $c->area?->code,
                    $c->phone,
                    $c->referred_by,
                    round((float) $c->total_lent, 2),
                    round((float) $c->total_collected, 2),
                    round((float) $c->loan_profit, 2),
                    $r['percent'] ?? '',
                    $r['label'] ?? 'Unrated',
                    $r['recommended_limit'] ?? 0,
                    $r['outstanding'] ?? 0,
                    $r['avg_repayment_days'] ?? '',
                    $r['completed_loans'] ?? 0,
                    $r['active_loans'] ?? 0,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function reportPdfExport(Request $request)
    {
        $customers = $this->reportQuery($request)->orderBy('name')->get();
        $ratings   = $this->ratingService->byIds($customers->pluck('id')->all());
        $filter    = $request->input('profit_filter', '');

        $pdf = Pdf::loadView('customers.report-pdf', compact('customers', 'ratings', 'filter'))
                  ->setPaper('a4', 'landscape');

        $label = $filter ? "-{$filter}" : '';
        return $pdf->download('customer-profit-report' . $label . '-' . now()->format('Y-m-d') . '.pdf');
    }

    public function reportExcelExport(Request $request)
    {
        $customers = $this->reportQuery($request)->orderBy('name')->get();
        $ratings   = $this->ratingService->byIds($customers->pluck('id')->all());
        $filter    = $request->input('profit_filter', '');

        $label = $filter ? "-{$filter}" : '';
        return Excel::download(
            new CustomerProfitExport($customers, $ratings),
            'customer-profit-report' . $label . '-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Shared query builder for the customer report (screen + export).
     */
    private function reportQuery(Request $request)
    {
        $principalExpr = 'CASE WHEN principal_amount > 0 THEN principal_amount ELSE total_amount * 0.8 END';

        $query = Customer::with('area')->visible()
            ->addSelect([
                'customers.*',
                'total_lent' => Ledger::selectRaw("COALESCE(SUM({$principalExpr}), 0)")
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true),
                'total_collected' => Ledger::selectRaw('COALESCE(SUM(paid_amount), 0)')
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true),
                'loan_profit' => Ledger::selectRaw("COALESCE(SUM(paid_amount) - SUM({$principalExpr}), 0)")
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true),
            ]);

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        if ($request->filled('mobile')) {
            $query->where('phone', 'like', '%' . $request->mobile . '%');
        }
        if ($request->filled('referred_by')) {
            $query->where('referred_by', 'like', '%' . $request->referred_by . '%');
        }
        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }
        if ($request->boolean('nill')) {
            $query->where('has_missing_amount', true);
        }

        // Profit / Loss filter
        $profitFilter = $request->input('profit_filter', '');
        if ($profitFilter === 'profitable') {
            $query->whereIn('customers.id', function ($sub) use ($principalExpr) {
                $sub->from('ledgers')->selectRaw('customer_id')->where('is_loan', true)
                    ->groupBy('customer_id')
                    ->havingRaw("SUM(paid_amount) - SUM({$principalExpr}) > 0");
            });
        } elseif ($profitFilter === 'loss') {
            $query->whereIn('customers.id', function ($sub) use ($principalExpr) {
                $sub->from('ledgers')->selectRaw('customer_id')->where('is_loan', true)
                    ->groupBy('customer_id')
                    ->havingRaw("SUM(paid_amount) - SUM({$principalExpr}) <= 0");
            });
        }

        // Date-period filter (based on customer created_at)
        $period = $request->input('period', '');
        $from   = null;
        $to     = now()->endOfDay();

        match ($period) {
            'today'  => $from = now()->startOfDay(),
            'week'   => $from = now()->startOfWeek(),
            'month'  => $from = now()->startOfMonth(),
            'year'   => $from = now()->startOfYear(),
            'custom' => (function () use ($request, &$from, &$to) {
                if ($request->filled('from')) $from = \Carbon\Carbon::parse($request->from)->startOfDay();
                if ($request->filled('to'))   $to   = \Carbon\Carbon::parse($request->to)->endOfDay();
            })(),
            default  => null,
        };

        if ($from) {
            $query->whereBetween('customers.created_at', [$from, $to]);
        }

        return $query;
    }

    private function generateCode(): string
    {
        $next = (Customer::max('id') ?? 0) + 1;

        return 'CUST-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
