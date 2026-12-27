<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'] ?? null,
            'body' => $this->resource['body'] ?? null,
            'url' => $this->resource['url'] ?? null,
            'created_at' => $this->resource['createdAt'] ?? null,
            'updated_at' => $this->resource['updatedAt'] ?? null,
            'parent_id' => $this->resource['parent']['id'] ?? null,
            'user' => isset($this->resource['user']) ? new UserResource($this->resource['user']) : null,
        ];
    }
}
