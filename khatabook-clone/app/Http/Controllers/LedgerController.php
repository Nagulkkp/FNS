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
        $ledgers = Ledger::with(['customer', 'supplier'])
            ->when($request->filled('type'), fn ($q) => $q->where('ledger_type', $request->type))
            ->withCount('transactions')
            ->latest()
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

    public function show(Ledger $ledger)
    {
        $ledger->load(['customer', 'supplier']);

        // Running balance statement (oldest first, active transactions only).
        $entries = $ledger->transactions()
            ->where('is_active', true)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $running = 0;
        $statement = $entries->map(function ($txn) use (&$running) {
            $delta = $txn->transaction_type === 'credit'
                ? (float) $txn->amount
                : -1 * (float) $txn->amount;
            $running += $delta;
            $txn->running_balance = $running;

            return $txn;
        });

        return view('ledgers.show', compact('ledger', 'statement'));
    }

    public function destroy(Ledger $ledger): RedirectResponse
    {
        $ledger->delete();
        $this->ledgerService->recalculateParty($ledger);

        return redirect()->route('ledgers.index')
            ->with('success', 'Ledger deleted successfully.');
    }
}
