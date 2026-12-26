<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowStateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'name' => $this->resource['name'] ?? null,
            'type' => $this->resource['type'] ?? null,
            'position' => $this->resource['position'] ?? null,
            'color' => $this->resource['color'] ?? null,
        ];
    }
}
