<?php

namespace App\Http\Requests;

use App\Support\SheetContext;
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
        $sheetId = SheetContext::activeId();

        return [
            'ledger_type' => ['required', Rule::in(['customer', 'supplier'])],
            'customer_id' => ['nullable', 'required_if:ledger_type,customer', Rule::exists('customers', 'id')->where('sheet_id', $sheetId)],
            'supplier_id' => ['nullable', 'required_if:ledger_type,supplier', Rule::exists('suppliers', 'id')->where('sheet_id', $sheetId)],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
