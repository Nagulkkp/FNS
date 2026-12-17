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
        ];
    }
}
