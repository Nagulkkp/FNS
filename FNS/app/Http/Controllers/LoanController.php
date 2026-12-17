<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ledger;
use App\Services\CustomerRatingService;
use App\Services\LoanService;
use App\Support\SheetContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function __construct(
        private LoanService $loanService,
        private CustomerRatingService $ratingService,
    ) {}

    public function create(Request $request)
    {
        $customers = Customer::active()->orderBy('name')->get();
        $ratings   = $this->ratingService->byIds($customers->pluck('id')->all());

        $customerInsights = $customers->mapWithKeys(function ($c) use ($ratings) {
            $r = $ratings[$c->id] ?? [];

            return [$c->id => [
                'rating_label'      => $r['label'] ?? 'Unrated',
                'rating_color'      => $r['color'] ?? 'muted',
                'rating_percent'    => $r['percent'] ?? null,
                'recommended_limit' => money($r['recommended_limit'] ?? 5000),
                'active_loans'      => $r['active_loans'] ?? 0,
                'completed_loans'   => $r['completed_loans'] ?? 0,
                'outstanding'       => money($r['outstanding'] ?? 0),
                'referred_by'       => $c->referred_by,
            ]];
        });

        return view('loans.create', [
            'customers'        => $customers,
            'presetCustomer'   => $request->input('customer_id'),
            'customerInsights' => $customerInsights,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $sheetId = SheetContext::activeId();
        $data = $request->validate([
            'customer_id'          => ['required', Rule::exists('customers', 'id')->where('sheet_id', $sheetId)],
            'amount'               => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'principal'            => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'discount_amount'      => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'referral_bonus'       => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'referral_customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where('sheet_id', $sheetId),
                'different:customer_id',
                Rule::requiredIf(fn () => (float) $request->input('referral_bonus', 0) > 0),
            ],
            'incentive_note'       => ['nullable', 'string', 'max:255'],
            'collection_type'      => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'period_days'          => ['required', 'integer', 'min:1', 'max:1000'],
            'start_date'           => ['required', 'date', 'before_or_equal:today'],
            'payment_method'       => ['required', Rule::in(['cash', 'upi', 'bank', 'card', 'cheque'])],
            'note'                 => ['nullable', 'string', 'max:1000'],
        ], [
            'referral_customer_id.required' => 'Please select the referring customer when entering a referral bonus.',
            'referral_customer_id.different' => 'The referring customer cannot be the same as the loan customer.',
        ]);

        $customer = Customer::findOrFail($data['customer_id']);
        $loan = $this->loanService->create($customer, $data);

        return redirect()->route('customers.show', $customer)
            ->with('success', "Loan {$loan->ledger_no} created for {$customer->name}.");
    }

    public function show(Ledger $loan)
    {
        abort_unless($loan->is_loan, 404);

        $loan->load('customer.area', 'referrerCustomer');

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
        $loan->load('customer', 'referrerCustomer');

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

        return view('loans.edit', compact('loan', 'referrerCustomers'));
    }

    public function update(Request $request, Ledger $loan): RedirectResponse
    {
        abort_unless($loan->is_loan, 404);

        $sheetId = SheetContext::activeId();
        $data = $request->validate([
            'loan_amount'          => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'principal_amount'     => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'discount_amount'      => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'referral_bonus'       => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'referral_customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where('sheet_id', $sheetId),
                Rule::notIn([$loan->customer_id]),
                Rule::requiredIf(fn () => (float) $request->input('referral_bonus', 0) > 0),
            ],
            'incentive_note'       => ['nullable', 'string', 'max:255'],
            'start_date'           => ['required', 'date'],
            'period_days'          => ['required', 'integer', 'min:1', 'max:1000'],
            'collection_type'      => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'remarks'              => ['nullable', 'string', 'max:1000'],
        ], [
            'referral_customer_id.required' => 'Please select the referring customer when entering a referral bonus.',
            'referral_customer_id.not_in' => 'The referring customer cannot be the same as the loan customer.',
        ]);

        $this->loanService->updateDetails($loan, $data);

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

    public function destroy(Ledger $loan): RedirectResponse
    {
        abort_unless($loan->is_loan, 404);

        $customerId = $loan->customer_id;
        $ledgerNo   = $loan->ledger_no;
        $this->loanService->delete($loan);

        return redirect()->route('customers.show', $customerId)
            ->with('success', "Loan {$ledgerNo} and all its discount/referral records deleted.");
    }
}
