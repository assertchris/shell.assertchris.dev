<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'key' => $this->resource['key'] ?? null,
            'name' => $this->resource['name'] ?? null,
        ];
    }
}
