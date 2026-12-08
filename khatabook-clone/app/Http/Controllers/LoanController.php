<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ledger;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function __construct(private LoanService $loanService) {}

    public function create(Request $request)
    {
        return view('loans.create', [
            'customers'      => Customer::active()->orderBy('name')->get(),
            'presetCustomer' => $request->input('customer_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id'     => ['required', 'exists:customers,id'],
            'amount'          => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'principal'       => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'collection_type' => ['required', Rule::in(['daily', 'weekly'])],
            'period_days'     => ['required', 'integer', 'min:1', 'max:1000'],
            'start_date'      => ['required', 'date', 'before_or_equal:today'],
            'payment_method'  => ['required', Rule::in(['cash', 'upi', 'bank', 'card', 'cheque'])],
            'note'            => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::findOrFail($data['customer_id']);
        $loan = $this->loanService->create($customer, $data);

        return redirect()->route('customers.show', $customer)
            ->with('success', "Loan {$loan->ledger_no} created for {$customer->name}.");
    }

    public function show(Ledger $loan)
    {
        abort_unless($loan->is_loan, 404);

        $loan->load('customer.area');

        $transactions = $loan->transactions()
            ->where('is_active', true)
            ->latest('transaction_date')
            ->latest('id')
            ->get();

        return view('loans.show', compact('loan', 'transactions'));
    }

    public function edit(Ledger $loan)
    {
        abort_unless($loan->is_loan, 404);
        $loan->load('customer');
        return view('loans.edit', compact('loan'));
    }

    public function update(Request $request, Ledger $loan): RedirectResponse
    {
        abort_unless($loan->is_loan, 404);

        $data = $request->validate([
            'principal_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'start_date'       => ['required', 'date'],
            'period_days'      => ['required', 'integer', 'min:1', 'max:1000'],
            'collection_type'  => ['required', Rule::in(['daily', 'weekly'])],
            'remarks'          => ['nullable', 'string', 'max:1000'],
        ]);

        $start   = Carbon::parse($data['start_date']);
        $dueDate = $start->copy()->addDays((int) $data['period_days']);

        $loan->update([
            'principal_amount' => $data['principal_amount'] ?: null,
            'start_date'       => $start->toDateString(),
            'due_date'         => $dueDate->toDateString(),
            'period_days'      => (int) $data['period_days'],
            'collection_type'  => $data['collection_type'],
            'remarks'          => $data['remarks'] ?? $loan->remarks,
        ]);

        return redirect()->route('customers.show', $loan->customer_id)
            ->with('success', "Loan {$loan->ledger_no} updated.");
    }

    public function complete(Ledger $loan): RedirectResponse
    {
        abort_unless($loan->is_loan, 404);
        $this->loanService->markCompleted($loan);

        return back()->with('success', "Loan {$loan->ledger_no} marked as completed.");
    }

    public function inactivate(Ledger $loan): RedirectResponse
    {
        abort_unless($loan->is_loan, 404);
        $this->loanService->markInactive($loan);

        return back()->with('success', "Loan {$loan->ledger_no} marked inactive and excluded from balances.");
    }

    public function reactivate(Ledger $loan): RedirectResponse
    {
        abort_unless($loan->is_loan, 404);
        $this->loanService->reactivate($loan);

        return back()->with('success', "Loan {$loan->ledger_no} reactivated.");
    }
}
