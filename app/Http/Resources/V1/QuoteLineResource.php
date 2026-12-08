<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'line_number', 'article_id', 'tariff_id', 'reference', 'designation', 'tariff_reference', 'tariff_designation', 'height', 'width', 'depth', 'thickness', 'quantity', 'unit_price', 'discount_percent', 'tax_rate', 'line_total']);
    }
}
