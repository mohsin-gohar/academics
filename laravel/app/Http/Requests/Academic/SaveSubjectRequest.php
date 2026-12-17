<?php

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->school_id !== null && $this->user()->isSchoolManagement();
    }

    public function rules(): array
    {
        $code = Rule::unique('subjects', 'subject_code')->where('school_id', $this->user()->school_id);
        if ($this->route('id') !== null) {
            $code->ignore((int) $this->route('id'));
        }

        return [
            'subject_code' => ['required', 'string', 'max:20', $code],
            'subject_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:10000'],
            'credits' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }
}
