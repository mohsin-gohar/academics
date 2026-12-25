<?php

namespace App\Http\Requests\Academic;

use Illuminate\Validation\Rule;

class UpdateSectionRequest extends StoreSectionRequest
{
    public function authorize(): bool
    {
        return \App\Models\Section::where('school_id', $this->user()->school_id)
            ->whereKey($this->route('id'))->exists();
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'section_code' => ['required', 'string', 'max:20', Rule::unique('sections', 'section_code')->where('school_id', $this->user()->school_id)->ignore((int) $this->route('id'))],
        ]);
    }
}
