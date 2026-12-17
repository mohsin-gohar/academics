<?php

namespace App\Http\Requests\Academic;

use App\Models\SchoolClass;
use Illuminate\Validation\Rule;

class UpdateClassRequest extends StoreClassRequest
{
    /**
     * Tenant authorization must run before validation: a user editing a class
     * that belongs to another school gets an explicit 403, not a validation
     * redirect that masks the cross-tenant attempt.
     */
    public function authorize(): bool
    {
        $class = SchoolClass::findForAuthorization($this->route('id'));

        if (! $class) {
            // Let the controller produce a 404.
            return true;
        }

        return (int) $class->school_id === (int) $this->user()?->school_id;
    }

    public function rules(): array
    {
        $schoolId = $this->user()?->school_id;

        return array_merge(parent::rules(), [
            'class_code' => [
                'required', 'string', 'max:20',
                Rule::unique('classes', 'class_code')
                    ->where(fn ($q) => $q->where('school_id', $schoolId))
                    ->ignore($this->route('id')),
            ],
        ]);
    }
}
