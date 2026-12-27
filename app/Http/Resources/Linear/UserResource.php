<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'name' => $this->resource['name'] ?? null,
            'display_name' => $this->resource['displayName'] ?? null,
            'email' => $this->resource['email'] ?? null,
            'active' => $this->resource['active'] ?? null,
        ];
    }
}
