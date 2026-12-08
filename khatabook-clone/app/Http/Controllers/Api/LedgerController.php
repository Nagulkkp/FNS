<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LedgerRequest;
use App\Http\Resources\LedgerResource;
use App\Models\Ledger;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class LedgerController extends Controller
{
    public function __construct(private LedgerService $ledgerService) {}

    public function index(Request $request)
    {
        $ledgers = Ledger::with(['customer', 'supplier'])
            ->when($request->filled('type'), fn ($q) => $q->where('ledger_type', $request->type))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return LedgerResource::collection($ledgers);
    }

    public function store(LedgerRequest $request)
    {
        abort_unless($request->user()->can('manage-ledgers'), 403);

        $ledger = $this->ledgerService->create($request->validated());

        return (new LedgerResource($ledger->load(['customer', 'supplier'])))->response()->setStatusCode(201);
    }

    public function show(Ledger $ledger)
    {
        return new LedgerResource($ledger->load(['customer', 'supplier', 'transactions']));
    }

    public function destroy(Request $request, Ledger $ledger)
    {
        abort_unless($request->user()->can('manage-ledgers'), 403);

        $ledger->delete();

        return response()->json(['message' => 'Ledger deleted.']);
    }
}
