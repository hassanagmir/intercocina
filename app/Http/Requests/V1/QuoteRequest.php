<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => 'required|integer|exists:users,id',
            'quote_date' => 'exclude',
            'valid_until' => 'exclude',
            'notes' => 'nullable|string|max:10000',
            'lines' => 'required|array|min:1|max:100',
            'lines.*.id' => 'sometimes|integer',
            'lines.*.article_id' => 'required|integer|exists:articles,id',
            'lines.*.tariff_id' => 'nullable|integer|exists:tariffs,id',
            'lines.*.height' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            'lines.*.width' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            'lines.*.depth' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            'lines.*.thickness' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            'lines.*.quantity' => 'required|numeric|gt:0|max:999999999.999|decimal:0,3',
            'lines.*.discount_percent' => 'sometimes|numeric|between:0,100|decimal:0,2',
            'lines.*.tax_rate' => 'sometimes|numeric|between:0,100|decimal:0,2',
        ];
    }
}
