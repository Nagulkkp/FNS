<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('privacy_mode')) {
            $this->merge(['privacy_mode' => $this->boolean('privacy_mode')]);
        }
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'display_name' => ['nullable', 'string', 'max:100'],
            'company_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'currency' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'max:64', 'timezone'],
            'mobile_layout'       => ['required', 'string', 'in:app,web'],
            'privacy_mode'        => ['nullable', 'boolean'],
            'google_maps_api_key' => ['nullable', 'string', 'max:200'],
            'theme_accent'        => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_sidebar_from'  => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_sidebar_to'    => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_sidebar_text'  => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_topbar_bg'     => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_topbar_text'   => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_font_family'   => ['nullable', 'string', 'in:system,inter,poppins,nunito,roboto,lato'],
            'theme_font_size'     => ['nullable', 'string', 'in:sm,md,lg'],
            'theme_body_color'    => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_page_bg'       => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }
}
