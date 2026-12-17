<?php

namespace App\Http\Controllers;

use App\Http\Requests\LedgerRequest;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Services\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LedgerController extends Controller
{
    public function __construct(private LedgerService $ledgerService) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $kind   = (string) ($request->input('kind') ?? '');
        $status = (string) ($request->input('status') ?? '');

        $query = Ledger::with([
            'customer' => fn ($q) => $q->withCount(['ledgers as loans_count' => fn ($lq) => $lq->where('is_loan', true)]),
            'supplier',
        ])
            ->when($request->filled('type'), fn ($q) => $q->where('ledger_type', $request->type))
            ->when($kind === 'loan', fn ($q) => $q->where('is_loan', true))
            ->when($kind === 'general', fn ($q) => $q->where('is_loan', false))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $status))
            ->when($request->filled('search'), function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->whereLike('ledger_no', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c
                            ->whereLike('name', "%{$search}%")
                            ->orWhereLike('phone', "%{$search}%")
                            ->orWhereLike('customer_code', "%{$search}%"))
                        ->orWhereHas('supplier', fn ($s) => $s
                            ->whereLike('name', "%{$search}%")
                            ->orWhereLike('phone', "%{$search}%")
                            ->orWhereLike('supplier_code', "%{$search}%"));
                });
            })
            ->withCount('transactions');

        $sort = (string) $request->input('sort', 'newest');
        match ($sort) {
            'oldest'       => $query->orderBy('id'),
            'loan_first'   => $query->orderByDesc('is_loan')->latest('id'),
            'balance_desc' => $query->orderByDesc('balance_amount')->latest('id'),
            'balance_asc'  => $query->orderBy('balance_amount')->orderBy('id'),
            'amount_desc'  => $query->orderByDesc('total_amount')->latest('id'),
            'amount_asc'   => $query->orderBy('total_amount')->orderBy('id'),
            default        => $query->latest('id'),
        };

        $ledgers = $query
            ->paginate(per_page())
            ->withQueryString();

        return view('ledgers.index', compact('ledgers'));
    }

    public function create()
    {
        return view('ledgers.create', [
            'customers' => Customer::active()->orderBy('name')->get(),
            'suppliers' => Supplier::active()->orderBy('name')->get(),
        ]);
    }

    public function store(LedgerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['ledger_type'] === 'customer') {
            $data['supplier_id'] = null;
        } else {
            $data['customer_id'] = null;
        }

        $ledger = $this->ledgerService->create($data);

        return redirect()->route('ledgers.show', $ledger)
            ->with('success', 'Ledger created successfully.');
    }

    public function show(Request $request, Ledger $ledger)
    {
        $ledger->load(['customer.area', 'supplier']);
        $showInactive = $request->boolean('show_inactive');

        // Running balance statement (oldest first over active transactions).
        $entries = $ledger->transactions()
            ->when(! $showInactive, fn ($q) => $q->where('is_active', true))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $running = 0.0;
        $statement = $entries->map(function ($txn) use (&$running) {
            if (! $txn->is_active) {
                $txn->running_balance = null;
                return $txn;
            }
            $delta = $txn->transaction_type === 'credit'
                ? (float) $txn->amount
                : -1 * (float) $txn->amount;
            $running += $delta;
            $txn->running_balance = round($running, 2);

            return $txn;
        });

        if ($request->input('order') === 'desc') {
            $statement = $statement->reverse()->values();
        }

        $inactiveCount = $ledger->transactions()->where('is_active', false)->count();

        return view('ledgers.show', compact('ledger', 'statement', 'showInactive', 'inactiveCount'));
    }

    public function destroy(Ledger $ledger): RedirectResponse
    {
        $ledger->delete();
        $this->ledgerService->recalculateParty($ledger);

        return redirect()->route('ledgers.index')
            ->with('success', 'Ledger deleted successfully.');
    }
}
