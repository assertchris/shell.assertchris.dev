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
            'createdAt' => $this->resource['createdAt'] ?? null,
            'updatedAt' => $this->resource['updatedAt'] ?? null,
            'parentId' => $this->resource['parent']['id'] ?? null,
            'user' => isset($this->resource['user']) ? new UserResource($this->resource['user']) : null,
        ];
    }
}
