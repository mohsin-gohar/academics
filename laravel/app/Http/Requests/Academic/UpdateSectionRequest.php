<?php

namespace App\Http\Requests\Academic;

use App\Models\Section;
use Illuminate\Validation\Rule;

class UpdateSectionRequest extends StoreSectionRequest
{
    /**
     * Tenant authorization before validation (see UpdateClassRequest).
     */
    public function authorize(): bool
    {
        $section = Section::findForAuthorization($this->route('id'));

        if (! $section) {
            return true;
        }

        return (int) $section->school_id === (int) $this->user()?->school_id;
    }

    public function rules(): array
    {
        $schoolId = $this->user()?->school_id;

        return array_merge(parent::rules(), [
            'section_code' => [
                'required', 'string', 'max:20',
                Rule::unique('sections', 'section_code')
                    ->where(fn ($q) => $q->where('school_id', $schoolId))
                    ->ignore($this->route('id')),
            ],
        ]);
    }
}
