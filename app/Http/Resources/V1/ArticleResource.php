<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'designation' => $this->designation,
            'name' => $this->name,
            'price' => $this->price,
            'color' => $this->color,
            'height' => $this->height,
            'width' => $this->width,
            'depth' => $this->depth,
            'thickness' => $this->thickness,
            'edge_banding' => $this->edge_banding,
            'description' => $this->description,
            'family_id' => $this->family_id,
            'category_id' => $this->category_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'tariffs' => TariffResource::collection($this->whenLoaded('tariffs')),
        ];
    }
}
