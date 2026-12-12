<?php

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'class_code' => ['required', 'string', 'max:20', 'unique:classes,class_code'],
            'class_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'capacity' => ['required', 'integer', 'min:0'],
            'room' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:Active,Inactive'],
        ];
    }
}
