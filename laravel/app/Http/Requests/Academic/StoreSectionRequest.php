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
        return [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('school_id', $this->user()->school_id)],
            'section_code' => ['required', 'string', 'max:20', Rule::unique('sections', 'section_code')->where('school_id', $this->user()->school_id)],
            'section_name' => ['required', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'room' => ['nullable', 'string', 'max:100'],
            'schedule' => ['nullable', 'string', 'max:255'],
        ];
    }
}
