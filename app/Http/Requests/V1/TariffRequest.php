<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('record');

        return [
            'title' => 'required|string|max:150',
            'reference' => ['required', 'string', 'max:50', 'exists:articles,reference', Rule::unique('tariffs', 'reference')->ignore($id)],
            'type' => 'required|string|max:50',
            'designation' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:0|max:9999999999.99',
        ];
    }
}
