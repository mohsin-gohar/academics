<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['school_code','subdomain','school_email','admin_email'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $this->merge([$field => $field === 'school_code' ? strtoupper($value) : strtolower($value)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'max:150'],
            'school_code' => ['required', 'string', 'max:20', 'unique:schools,school_code'],
            'institution_type' => ['nullable', 'in:school,college,university,center'],
            'currency_code' => ['nullable', 'in:PKR,USD,EUR,GBP,AED,SAR,INR,CAD,AUD'],
            'subdomain' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:schools,subdomain'],
            'school_email' => ['required', 'email', 'max:150', 'unique:schools,school_email'],
            'school_phone' => ['nullable', 'string', 'max:20'],
            'school_address' => ['nullable', 'string', 'max:500'],
            'owner_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ];
    }
}
