<?php

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClassRequest extends StoreClassRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'class_code' => ['required', 'string', 'max:20', 'unique:classes,class_code,' . $this->route('class')],
        ]);
    }
}
