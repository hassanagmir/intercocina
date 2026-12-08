<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('record');

        return [
            'reference' => ['required', 'string', 'max:50', Rule::unique('articles', 'reference')->ignore($id)],
            'designation' => 'required|string|max:255',
            'name' => 'nullable|string|max:150',
            'price' => 'sometimes|numeric|min:0|max:9999999999.99',
            'color' => 'nullable|string|max:255',
            'height' => 'nullable|numeric|min:0|max:99999999.99',
            'width' => 'nullable|numeric|min:0|max:99999999.99',
            'depth' => 'nullable|numeric|min:0|max:99999999.99',
            'thickness' => 'nullable|numeric|min:0|max:99999999.99',
            'edge_banding' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'family_id' => 'required|integer|exists:families,id',
            'category_id' => 'nullable|integer|exists:article_categories,id',
        ];
    }
}
