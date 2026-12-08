<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LedgerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-ledgers') ?? false;
    }

    public function rules(): array
    {
        return [
            'ledger_type' => ['required', Rule::in(['customer', 'supplier'])],
            'customer_id' => ['nullable', 'required_if:ledger_type,customer', 'exists:customers,id'],
            'supplier_id' => ['nullable', 'required_if:ledger_type,supplier', 'exists:suppliers,id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
