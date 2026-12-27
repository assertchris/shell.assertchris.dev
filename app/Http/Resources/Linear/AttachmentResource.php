<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'] ?? null,
            'title' => $this->resource['title'] ?? null,
            'subtitle' => $this->resource['subtitle'] ?? null,
            'url' => $this->resource['url'] ?? null,
            'created_at' => $this->resource['createdAt'] ?? null,
            'updated_at' => $this->resource['updatedAt'] ?? null,
            'creator' => isset($this->resource['creator']) ? new UserResource($this->resource['creator']) : null,
        ];
    }
}
