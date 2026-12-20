<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Services\LedgerService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionService $service,
        private LedgerService $ledgerService,
    ) {}

    public function index(Request $request)
    {
        $baseQuery = Transaction::query()
            ->excludeHidden()
            ->when(! $request->boolean('show_inactive'), fn ($q) => $q->where('transactions.is_active', true))
            ->when($request->boolean('show_inactive'), fn ($q) => $q->where('transactions.is_active', false))
            ->when($request->filled('type'), fn ($q) => $q->where('transaction_type', $request->type))
            ->when($request->filled('method'), fn ($q) => $q->where('payment_method', $request->method))
            ->when($request->filled('from'), fn ($q) => $q->where('transaction_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->where('transaction_date', '<', \Carbon\Carbon::parse($request->to)->addDay()->toDateString()))
            ->when($request->filled('area_id'), fn ($q) => $q->whereHas('ledger.customer', fn ($c) => $c->where('area_id', $request->area_id)))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(function ($w) use ($term) {
                    $w->whereLike('transaction_no', $term)
                        ->orWhereHas('ledger.customer', fn ($c) => $c->whereLike('name', $term))
                        ->orWhereHas('ledger.supplier', fn ($s) => $s->whereLike('name', $term));
                });
            });

        $agg = (clone $baseQuery)
            ->join('ledgers as agg_ledgers', 'agg_ledgers.id', '=', 'transactions.ledger_id')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' THEN transactions.amount ELSE 0 END), 0) as total_given")
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' AND agg_ledgers.ledger_type = 'customer' THEN transactions.amount ELSE 0 END), 0) as customer_given")
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' AND agg_ledgers.ledger_type = 'supplier' THEN transactions.amount ELSE 0 END), 0) as supplier_given")
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type IN ('payment', 'debit') THEN transactions.amount ELSE 0 END), 0) as total_collected")
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type IN ('payment', 'debit') AND agg_ledgers.ledger_type = 'customer' THEN transactions.amount ELSE 0 END), 0) as customer_collected")
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type IN ('payment', 'debit') AND agg_ledgers.ledger_type = 'supplier' THEN transactions.amount ELSE 0 END), 0) as supplier_collected")
            ->selectRaw("SUM(CASE WHEN transactions.payment_method = 'cash' THEN 1 ELSE 0 END) as cash_count")
            ->selectRaw("SUM(CASE WHEN transactions.payment_method = 'upi' THEN 1 ELSE 0 END) as upi_count")
            ->first();

        $totalGiven        = round((float) ($agg->total_given ?? 0), 2);
        $customerGiven     = round((float) ($agg->customer_given ?? 0), 2);
        $supplierGiven     = round((float) ($agg->supplier_given ?? 0), 2);
        $totalCollected    = round((float) ($agg->total_collected ?? 0), 2);
        $customerCollected = round((float) ($agg->customer_collected ?? 0), 2);
        $supplierCollected = round((float) ($agg->supplier_collected ?? 0), 2);
        $summary = [
            'total_count'        => (int) ($agg->total_count ?? 0),
            'total_given'        => $totalGiven,
            'customer_given'     => $customerGiven,
            'supplier_given'     => $supplierGiven,
            'total_collected'    => $totalCollected,
            'customer_collected' => $customerCollected,
            'supplier_collected' => $supplierCollected,
            'net'                => round($totalGiven - $totalCollected, 2),
            'customer_net'       => round($customerGiven - $customerCollected, 2),
            'cash_count'         => (int) ($agg->cash_count ?? 0),
            'upi_count'          => (int) ($agg->upi_count ?? 0),
        ];

        $sort = (string) $request->input('sort', 'recent');

        $txnQuery = (clone $baseQuery)
            ->with(['ledger.customer', 'ledger.supplier', 'ledger.referrerCustomer']);

        match ($sort) {
            'oldest'      => $txnQuery->orderBy('transaction_date')->orderBy('id'),
            'amount_desc' => $txnQuery->orderByDesc('amount')->orderByDesc('id'),
            'amount_asc'  => $txnQuery->orderBy('amount')->orderBy('id'),
            default       => $txnQuery->latest('transaction_date')->latest('id'),
        };

        $transactions = $txnQuery
            ->paginate(per_page())
            ->withQueryString();

        $areas     = Area::allOrdered();
        $areasById = $areas->keyBy('id');
        foreach ($transactions as $txn) {
            $cust = $txn->ledger?->customer;
            if ($cust) {
                $cust->setRelation('area', $cust->area_id ? $areasById->get($cust->area_id) : null);
            }
        }

        // Matching loan Discount & Referral Bonus cash-outs (separate from loan ledger balance)
        $incentiveDir = $sort === 'oldest' ? 'asc' : 'desc';
        $incentiveLoans = collect();
        if (! $request->boolean('show_inactive') && in_array($request->input('type', ''), ['', 'credit'], true)) {
            $incentiveLoans = Ledger::query()
                ->with(['customer', 'referrerCustomer'])
                ->where('is_loan', true)
                ->where('ledger_type', 'customer')
                ->where('status', '!=', 'inactive')
                ->where('total_amount', '>', 0)
                ->where(fn ($w) => $w->where('discount_amount', '>', 0)->orWhere('referral_bonus', '>', 0))
                ->whereHas('customer', fn ($c) => $c->where('is_hidden', false)
                    ->when($request->filled('area_id'), fn ($a) => $a->where('area_id', $request->area_id)))
                ->when($request->filled('from'), fn ($q) => $q->where('start_date', '>=', $request->from))
                ->when($request->filled('to'), fn ($q) => $q->where('start_date', '<', \Carbon\Carbon::parse($request->to)->addDay()->toDateString()))
                ->when($request->filled('search'), function ($q) use ($request) {
                    $term = '%' . trim($request->search) . '%';
                    $q->where(function ($w) use ($term) {
                        $w->whereLike('ledger_no', $term)
                            ->orWhereHas('customer', fn ($c) => $c->whereLike('name', $term))
                            ->orWhereHas('referrerCustomer', fn ($r) => $r->whereLike('name', $term));
                    });
                })
                ->orderBy('start_date', $incentiveDir)
                ->orderBy('id', $incentiveDir)
                ->limit(25)
                ->get();

            foreach ($incentiveLoans as $il) {
                if ($il->customer) {
                    $il->customer->setRelation('area', $il->customer->area_id ? $areasById->get($il->customer->area_id) : null);
                }
            }
        }

        // Per-entry historical ledger balance as of each transaction, so closing
        // a loan shows ₹0.00 / Settled on that row even if a new loan follows.
        $loanBalanceMap = $this->ledgerService->entryBalanceMap($transactions->items());
        Transaction::preloadPunctuality($transactions->items());

        return view('transactions.index', compact('transactions', 'areas', 'loanBalanceMap', 'summary', 'incentiveLoans', 'sort'));
    }

    public function create(Request $request)
    {
        $presetLedger = $request->filled('ledger_id')
            ? Ledger::with(['customer', 'supplier'])->find($request->input('ledger_id'))
            : null;

        $presetCustomer = $request->input('customer_id') ?: $presetLedger?->customer_id;
        $presetSupplier = $request->input('supplier_id') ?: $presetLedger?->supplier_id;
        $presetType     = $request->input('type', $presetLedger?->is_loan ? 'payment' : 'credit');

        $customerLedgers = Ledger::where('ledger_type', 'customer')
            ->whereNotNull('customer_id')
            ->where('status', '!=', 'inactive')
            ->orderByDesc('is_loan')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get(['id', 'customer_id', 'ledger_no', 'is_loan', 'status', 'balance_amount', 'collection_type'])
            ->groupBy('customer_id')
            ->map(fn ($group) => $group->map(fn ($l) => [
                'id'      => $l->id,
                'no'      => $l->ledger_no,
                'is_loan' => (bool) $l->is_loan,
                'status'  => $l->status,
                'balance' => (float) $l->balance_amount,
                'label'   => $l->is_loan
                    ? "{$l->ledger_no} · Loan (" . ucfirst($l->collection_type ?? 'daily') . ', ' . ucfirst($l->status) . ' · ' . money($l->balance_amount) . ' left)'
                    : "{$l->ledger_no} · General Ledger (" . money($l->balance_amount) . ')',
            ])->values());

        $redirectTo = $this->safeRedirectUrl($request->input('redirect_to'), '');

        return view('transactions.create', [
            'customers'       => Customer::active()->orderBy('name')->get(),
            'suppliers'       => Supplier::active()->orderBy('name')->get(),
            'presetType'      => $presetType,
            'presetCustomer'  => $presetCustomer,
            'presetSupplier'  => $presetSupplier,
            'presetLedger'    => $presetLedger?->id,
            'customerLedgers' => $customerLedgers,
            'redirectTo'      => $redirectTo,
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $transaction = $this->service->record($request->validated());

        $redirectTo = $this->safeRedirectUrl($request->input('redirect_to'), route('transactions.index'));

        return redirect($redirectTo)
            ->with('success', 'Transaction ' . $transaction->transaction_no . ' recorded successfully.');
    }

    public function edit(Transaction $transaction)
    {
        $transaction->load('ledger.customer', 'ledger.supplier', 'ledger.referrerCustomer');

        $referrerCustomers = collect();
        if ($transaction->ledger?->is_loan && $transaction->transaction_type === 'credit') {
            $loan = $transaction->ledger;
            $referrerCustomers = Customer::query()
                ->where('id', '!=', $loan->customer_id)
                ->where(function ($q) use ($loan) {
                    $q->where('status', 'active');
                    if ($loan->referral_customer_id) {
                        $q->orWhere('id', $loan->referral_customer_id);
                    }
                })
                ->orderBy('name')
                ->get(['id', 'customer_code', 'name', 'phone']);
        }

        return view('transactions.edit', compact('transaction', 'referrerCustomers'));
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $data = $request->validated();

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $transaction, $data) {
            $this->service->update($transaction, $data);

            $ledger = $transaction->ledger;
            if ($request->boolean('loan_fields_present') && $ledger?->is_loan && $transaction->transaction_type === 'credit') {
                $ledger->update([
                    'principal_amount'     => ! empty($data['principal_amount']) ? $data['principal_amount'] : null,
                    'discount_amount'      => round((float) ($data['discount_amount'] ?? 0), 2),
                    'referral_bonus'       => round((float) ($data['referral_bonus'] ?? 0), 2),
                    'referral_customer_id' => ! empty($data['referral_customer_id']) ? (int) $data['referral_customer_id'] : null,
                    'incentive_note'       => ($data['incentive_note'] ?? null) ?: null,
                ]);
            }
        });

        $redirectTo = $this->safeRedirectUrl($request->input('redirect_to'), route('transactions.index'));

        return redirect($redirectTo)->with('success', 'Transaction updated successfully.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->service->delete($transaction);

        $redirectTo = $this->safeRedirectUrl($request->input('redirect_to'), route('transactions.index'));

        return redirect($redirectTo)->with('success', 'Transaction deleted successfully.');
    }

    /**
     * Allow only same-origin or relative redirects to prevent open redirects.
     */
    private function safeRedirectUrl(?string $target, string $fallback): string
    {
        if (! $target) {
            return $fallback;
        }

        if (str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
            return $target;
        }

        $appUrl = rtrim(url('/'), '/');
        if ($target === $appUrl || str_starts_with($target, $appUrl . '/')) {
            return $target;
        }

        return $fallback;
    }

    public function toggleActive(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->service->setActive($transaction, ! $transaction->is_active);

        $label = $transaction->is_active ? 'reactivated' : 'marked inactive';
        $redirectTo = $this->safeRedirectUrl($request->input('redirect_to'), '');

        if ($redirectTo !== '') {
            return redirect($redirectTo)->with('success', "Transaction {$transaction->transaction_no} {$label}. Balances recalculated.");
        }

        return back()->with('success', "Transaction {$transaction->transaction_no} {$label}. Balances recalculated.");
    }
}
