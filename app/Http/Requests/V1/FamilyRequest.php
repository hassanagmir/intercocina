<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FamilyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('record');

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('families', 'code')->ignore($id)],
            'title' => 'required|string|max:150',
        ];
    }
}
