<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class ArticleCategoryRequest extends FormRequest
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
            'parent_id' => 'nullable|integer|exists:article_categories,id',
        ];
    }
}
