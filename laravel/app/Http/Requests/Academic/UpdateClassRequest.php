<?php

namespace App\Http\Requests\Academic;

use App\Models\SchoolClass;
use Illuminate\Validation\Rule;

class UpdateClassRequest extends StoreClassRequest
{
    public function authorize(): bool
    {
        return SchoolClass::where('school_id', $this->user()->school_id)->whereKey($this->route('id'))->exists();
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'class_code' => ['required', 'string', 'max:20', Rule::unique('classes', 'class_code')->where('school_id', $this->user()->school_id)->ignore((int) $this->route('id'))],
        ]);
    }
}
