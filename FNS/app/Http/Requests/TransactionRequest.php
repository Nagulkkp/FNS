<?php

namespace App\Http\Requests;

use App\Support\SheetContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-transactions') ?? false;
    }

    public function rules(): array
    {
        $sheetId = SheetContext::activeId();
        $txn = $this->route('transaction');
        $borrowerId = $txn?->ledger?->customer_id;

        return [
            'ledger_id' => ['nullable', Rule::exists('ledgers', 'id')->where('sheet_id', $sheetId)],
            'ledger_type' => ['required_without:ledger_id', Rule::in(['customer', 'supplier'])],
            'customer_id' => ['nullable', 'required_if:ledger_type,customer', Rule::exists('customers', 'id')->where('sheet_id', $sheetId)],
            'supplier_id' => ['nullable', 'required_if:ledger_type,supplier', Rule::exists('suppliers', 'id')->where('sheet_id', $sheetId)],
            'transaction_type' => ['required', Rule::in(['credit', 'debit', 'payment'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'payment_method' => ['required', Rule::in(['cash', 'upi', 'bank', 'card', 'cheque'])],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:1000'],
            'collected_at' => ['nullable', 'date'],
            'collector_lat' => ['nullable', 'numeric', 'min:-90', 'max:90'],
            'collector_lng' => ['nullable', 'numeric', 'min:-180', 'max:180'],
            'is_active' => ['nullable', 'boolean'],
            'loan_fields_present' => ['nullable', 'boolean'],
            'principal_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'referral_bonus' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'referral_customer_id' => array_values(array_filter([
                'nullable',
                Rule::exists('customers', 'id')->where('sheet_id', $sheetId),
                $borrowerId ? Rule::notIn([$borrowerId]) : null,
                Rule::requiredIf(fn () => (float) $this->input('referral_bonus', 0) > 0),
            ])),
            'incentive_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'referral_customer_id.required' => 'Please select the referring customer when entering a referral bonus.',
            'referral_customer_id.not_in'   => 'The referring customer cannot be the same as the loan customer.',
        ];
    }
}
