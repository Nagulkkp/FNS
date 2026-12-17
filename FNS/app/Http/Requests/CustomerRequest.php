<?php

namespace App\Http\Requests;

use App\Support\SheetContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-customers') ?? false;
    }

    public function rules(): array
    {
        $customerId = $this->route('customer')?->id;

        return [
            'name'            => ['required', 'string', 'max:255'],
            'phone'           => ['required', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'email'           => ['nullable', 'email', 'max:255'],
            'address'         => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'status'          => ['required', Rule::in(['active', 'inactive'])],
            'area_id'         => ['nullable', Rule::exists('areas', 'id')->where('sheet_id', SheetContext::activeId())],
            'referred_by'     => ['nullable', 'string', 'max:100'],
            'latitude'           => ['nullable', 'numeric', 'min:-90', 'max:90'],
            'longitude'          => ['nullable', 'numeric', 'min:-180', 'max:180'],
            'landmark'           => ['nullable', 'string', 'max:255'],
            'has_missing_amount' => ['nullable', 'boolean'],
            'payment_flag'       => ['nullable', Rule::in(['reliable', 'partial_chance', 'not_payable'])],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid phone number.',
        ];
    }
}
