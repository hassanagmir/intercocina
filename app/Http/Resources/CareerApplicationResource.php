<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CareerApplicationResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return ['message' => 'Candidature envoyée', 'id' => $this->id];
    }
}
