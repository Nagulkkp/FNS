<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $service) {}

    public function index(Request $request)
    {
        $transactions = Transaction::with('ledger')
            ->when($request->filled('type'), fn ($q) => $q->where('transaction_type', $request->type))
            ->latest('transaction_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return TransactionResource::collection($transactions);
    }

    public function store(TransactionRequest $request)
    {
        $transaction = $this->service->record($request->validated());

        return (new TransactionResource($transaction))->response()->setStatusCode(201);
    }

    public function show(Transaction $transaction)
    {
        return new TransactionResource($transaction);
    }

    public function update(TransactionRequest $request, Transaction $transaction)
    {
        $this->service->update($transaction, $request->validated());

        return new TransactionResource($transaction->fresh());
    }

    public function destroy(Transaction $transaction)
    {
        $this->service->delete($transaction);

        return response()->json(['message' => 'Transaction deleted.']);
    }
}
