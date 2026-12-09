<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $service) {}

    public function index(Request $request)
    {
        $transactions = Transaction::with('ledger.customer', 'ledger.supplier')
            ->excludeHidden()
            ->when(! $request->boolean('show_inactive'), fn ($q) => $q->where('transactions.is_active', true))
            ->when($request->boolean('show_inactive'), fn ($q) => $q->where('transactions.is_active', false))
            ->when($request->filled('type'), fn ($q) => $q->where('transaction_type', $request->type))
            ->when($request->filled('method'), fn ($q) => $q->where('payment_method', $request->method))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->to))
            ->when($request->filled('area_id'), fn ($q) => $q->whereHas('ledger.customer', fn ($c) => $c->where('area_id', $request->area_id)))
            ->when($request->filled('search'), fn ($q) => $q->whereHas('ledger.customer', fn ($c) => $c->where('name', 'like', '%' . $request->search . '%')))
            ->latest('transaction_date')
            ->latest('id')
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

        // Per-entry loan balance: the amount still owed on the loan *as of* each
        // transaction, so every row shows its historical balance rather than the
        // loan's single current remaining figure.
        $loanBalanceMap = $this->loanBalanceMap(collect($transactions->items()));

        return view('transactions.index', compact('transactions', 'areas', 'loanBalanceMap'));
    }

    /**
     * Build a map of transaction id → loan balance owed as of that entry, for the
     * loan transactions on the current page. Computed over the full active history
     * of each involved loan ledger (credits add to the balance, payments/debits
     * reduce it), keyed by transaction id.
     *
     * @return array<int, float>
     */
    private function loanBalanceMap(\Illuminate\Support\Collection $pageTxns): array
    {
        $loanLedgerIds = $pageTxns
            ->filter(fn ($t) => $t->ledger && $t->ledger->is_loan)
            ->pluck('ledger_id')->unique()->values()->all();

        if (empty($loanLedgerIds)) {
            return [];
        }

        $map     = [];
        $running = [];

        Transaction::whereIn('ledger_id', $loanLedgerIds)
            ->where('is_active', true)
            ->orderBy('ledger_id')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get(['id', 'ledger_id', 'transaction_type', 'amount'])
            ->each(function ($t) use (&$map, &$running) {
                $bal = $running[$t->ledger_id] ?? 0.0;
                $bal += $t->transaction_type === 'credit' ? (float) $t->amount : -(float) $t->amount;
                $running[$t->ledger_id] = $bal;
                $map[$t->id] = round($bal, 2);
            });

        return $map;
    }

    public function create(Request $request)
    {
        return view('transactions.create', [
            'customers' => Customer::active()->orderBy('name')->get(),
            'suppliers' => Supplier::active()->orderBy('name')->get(),
            'presetType' => $request->input('type', 'credit'),
            'presetCustomer' => $request->input('customer_id'),
            'presetSupplier' => $request->input('supplier_id'),
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $transaction = $this->service->record($request->validated());

        return redirect()->route('transactions.index')
            ->with('success', 'Transaction ' . $transaction->transaction_no . ' recorded successfully.');
    }

    public function edit(Transaction $transaction)
    {
        $transaction->load('ledger.customer', 'ledger.supplier');

        return view('transactions.edit', compact('transaction'));
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->service->update($transaction, $request->validated());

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

    public function toggleActive(Transaction $transaction): RedirectResponse
    {
        $this->service->setActive($transaction, ! $transaction->is_active);

        $label = $transaction->is_active ? 'reactivated' : 'marked inactive';

        return back()->with('success', "Transaction {$transaction->transaction_no} {$label}. Balances recalculated.");
    }
}
