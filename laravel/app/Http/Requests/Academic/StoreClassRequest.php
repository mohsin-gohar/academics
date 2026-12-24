<?php

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'class_code' => ['required', 'string', 'max:20', Rule::unique('classes', 'class_code')->where('school_id', $this->user()->school_id)],
            'class_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'capacity' => ['required', 'integer', 'min:0'],
            'room' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:Active,Inactive'],
        ];
    }
}
