<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function __construct(private LedgerService $ledgerService) {}

    public function index(Request $request)
    {
        $customers = Customer::search($request->input('search'))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return CustomerResource::collection($customers);
    }

    public function store(CustomerRequest $request)
    {
        $data = $request->validated();
        $opening = (float) ($data['opening_balance'] ?? 0);

        $customer = DB::transaction(function () use ($data, $opening) {
            $customer = Customer::create([
                ...$data,
                'customer_code' => 'CUST-' . str_pad((string) ((Customer::max('id') ?? 0) + 1), 5, '0', STR_PAD_LEFT),
                'opening_balance' => $opening,
                'current_balance' => $opening,
                'created_by' => auth()->id(),
            ]);
            $this->ledgerService->primaryLedgerFor('customer', $customer->id);

            return $customer;
        });

        return (new CustomerResource($customer))->response()->setStatusCode(201);
    }

    public function show(Customer $customer)
    {
        return new CustomerResource($customer);
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        return new CustomerResource($customer);
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return response()->json(['message' => 'Customer deleted.']);
    }
}
