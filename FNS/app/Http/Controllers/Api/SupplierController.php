<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use App\Services\LedgerService;
use App\Support\SheetContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function __construct(private LedgerService $ledgerService) {}

    public function index(Request $request)
    {
        $suppliers = Supplier::search($request->input('search'))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return SupplierResource::collection($suppliers);
    }

    public function store(SupplierRequest $request)
    {
        $data = $request->validated();
        $opening = (float) ($data['opening_balance'] ?? 0);

        $supplier = DB::transaction(function () use ($data, $opening) {
            $supplier = Supplier::create([
                ...$data,
                'supplier_code' => SheetContext::nextCode(Supplier::class, 'supplier_code', 'SUPP-', 5),
                'opening_balance' => $opening,
                'current_balance' => $opening,
                'created_by' => auth()->id(),
            ]);
            $this->ledgerService->primaryLedgerFor('supplier', $supplier->id);

            return $supplier;
        });

        return (new SupplierResource($supplier))->response()->setStatusCode(201);
    }

    public function show(Supplier $supplier)
    {
        return new SupplierResource($supplier);
    }

    public function update(SupplierRequest $request, Supplier $supplier)
    {
        $data = $request->validated();

        DB::transaction(function () use ($supplier, $data) {
            $oldOpening = (float) $supplier->opening_balance;
            $newOpening = (float) ($data['opening_balance'] ?? $oldOpening);

            $supplier->update($data);

            $supplier->current_balance = (float) $supplier->current_balance + ($newOpening - $oldOpening);
            $supplier->opening_balance = $newOpening;
            $supplier->save();
        });

        return new SupplierResource($supplier->fresh());
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return response()->json(['message' => 'Supplier deleted.']);
    }
}
