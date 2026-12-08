<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quote_number' => $this->quote_number,
            'client_id' => $this->client_id,
            'client' => new ClientResource($this->whenLoaded('client')),
            'quote_date' => $this->quote_date->toDateString(),
            'valid_until' => $this->valid_until?->toDateString(),
            'status' => $this->status->value,
            'total_excl_tax' => $this->total_excl_tax,
            'total_tax' => $this->total_tax,
            'total_incl_tax' => $this->total_incl_tax,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'lines' => QuoteLineResource::collection($this->whenLoaded('lines')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
