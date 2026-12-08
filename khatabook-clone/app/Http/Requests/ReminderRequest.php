<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-reminders') ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'message' => ['required', 'string', 'max:1000'],
            'reminder_date' => ['required', 'date'],
            'status' => ['nullable', Rule::in(['pending', 'sent', 'cancelled'])],
        ];
    }
}
