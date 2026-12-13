<?php

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolId = $this->user()?->school_id;

        return [
            // A section may only reference a class from the user's own school.
            'class_id' => [
                'required', 'integer',
                Rule::exists('classes', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'section_code' => [
                'required', 'string', 'max:20',
                Rule::unique('sections', 'section_code')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'section_name' => ['required', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'room' => ['nullable', 'string', 'max:100'],
            'schedule' => ['nullable', 'string', 'max:255'],
        ];
    }
}
