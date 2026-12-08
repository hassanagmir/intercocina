<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('record');

        return [
            'client_id' => 'required|integer|exists:users,id',
            'percentage' => 'required|numeric|between:0,100',
            'family_id' => ['required', 'integer', 'exists:families,id', Rule::unique('discounts')->where('client_id', $this->input('client_id'))->ignore($id)],
        ];
    }
}
