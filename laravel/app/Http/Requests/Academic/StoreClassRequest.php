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
        $schoolId = $this->user()?->school_id;

        return [
            // Class codes are unique per school, matching the composite
            // (school_id, class_code) database index.
            'class_code' => [
                'required', 'string', 'max:20',
                Rule::unique('classes', 'class_code')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'class_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'capacity' => ['required', 'integer', 'min:0'],
            'room' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:Active,Inactive'],
        ];
    }
}
