<?php

namespace App\Http\Requests\Academic;

class UpdateSectionRequest extends StoreSectionRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'section_code' => ['required', 'string', 'max:20', 'unique:sections,section_code,' . $this->route('section')],
        ]);
    }
}
