<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'] ?? null,
            'name' => $this->resource['name'] ?? null,
            'color' => $this->resource['color'] ?? null,
            'description' => $this->resource['description'] ?? null,
            'team' => isset($this->resource['team']) ? new TeamResource($this->resource['team']) : null,
        ];
    }
}
