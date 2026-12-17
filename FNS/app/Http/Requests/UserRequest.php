<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-users') ?? false;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;
        $allowedRoles = $this->user()?->isSuperAdmin()
            ? ['super_admin', 'admin', 'staff']
            : ['admin', 'staff'];

        return [
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone'       => ['nullable', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'role'        => ['required', Rule::in($allowedRoles)],
            'status'      => ['required', Rule::in(['active', 'inactive'])],
            'sheet_ids'   => ['nullable', 'array'],
            'sheet_ids.*' => ['integer', 'exists:sheets,id'],
            'password'    => [$userId ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }
}
