<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use App\Services\LedgerService;
use App\Support\SheetContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function __construct(private LedgerService $ledgerService) {}

    public function index(Request $request)
    {
        $query = Supplier::search($request->input('search'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

        $totalsAgg = (clone $query)
            ->selectRaw('COALESCE(SUM(CASE WHEN current_balance < 0 THEN ABS(current_balance) ELSE 0 END), 0) as give_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN current_balance > 0 THEN current_balance ELSE 0 END), 0) as get_total')
            ->first();

        $youllGiveTotal = (float) ($totalsAgg->give_total ?? 0);
        $youllGetTotal  = (float) ($totalsAgg->get_total ?? 0);

        $sort = (string) $request->input('sort', 'newest');
        match ($sort) {
            'oldest'       => $query->orderBy('id'),
            'name_asc'     => $query->orderBy('name'),
            'name_desc'    => $query->orderByDesc('name'),
            'balance_desc' => $query->orderByDesc('current_balance')->orderByDesc('id'),
            'balance_asc'  => $query->orderBy('current_balance')->orderBy('id'),
            default        => $query->latest('id'),
        };

        $suppliers = $query
            ->paginate(per_page())
            ->withQueryString();

        return view('suppliers.index', compact('suppliers', 'youllGiveTotal', 'youllGetTotal'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $opening = (float) ($data['opening_balance'] ?? 0);

        $supplier = DB::transaction(function () use ($data, $opening) {
            $supplier = Supplier::create([
                ...$data,
                'supplier_code' => $this->generateCode(),
                'opening_balance' => $opening,
                'current_balance' => $opening,
                'created_by' => auth()->id(),
            ]);

            $this->ledgerService->primaryLedgerFor('supplier', $supplier->id);

            return $supplier;
        });

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', 'Supplier created successfully.');
    }

    public function show(Request $request, Supplier $supplier)
    {
        $showInactive = $request->boolean('show_inactive');
        $inactiveCount = $supplier->transactions()->where('transactions.is_active', false)->count();

        $transactions = $supplier->transactions()
            ->with('ledger')
            ->when(! $showInactive, fn ($q) => $q->where('transactions.is_active', true))
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(per_page(15, [15, 50, 100]))
            ->withQueryString();

        return view('suppliers.show', compact('supplier', 'transactions', 'showInactive', 'inactiveCount'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($supplier, $data) {
            $oldOpening = (float) $supplier->opening_balance;
            $newOpening = (float) ($data['opening_balance'] ?? 0);

            $supplier->update($data);

            $supplier->current_balance = (float) $supplier->current_balance + ($newOpening - $oldOpening);
            $supplier->opening_balance = $newOpening;
            $supplier->save();
        });

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }

    private function generateCode(): string
    {
        return SheetContext::nextCode(Supplier::class, 'supplier_code', 'SUPP-', 5);
    }
}
