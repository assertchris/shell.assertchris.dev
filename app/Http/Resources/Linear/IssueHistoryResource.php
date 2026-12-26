<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IssueHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'] ?? null,
            'createdAt' => $this->resource['createdAt'] ?? null,
            'updatedAt' => $this->resource['updatedAt'] ?? null,
            'archived' => $this->resource['archived'] ?? null,
            'actor' => isset($this->resource['actor']) ? new UserResource($this->resource['actor']) : null,
            'fromState' => $this->resource['fromState'] ?? null,
            'toState' => $this->resource['toState'] ?? null,
            'fromAssignee' => isset($this->resource['fromAssignee']) ? new UserResource($this->resource['fromAssignee']) : null,
            'toAssignee' => isset($this->resource['toAssignee']) ? new UserResource($this->resource['toAssignee']) : null,
            'fromParent' => $this->resource['fromParent'] ?? null,
            'toParent' => $this->resource['toParent'] ?? null,
            'fromPriority' => $this->resource['fromPriority'] ?? null,
            'toPriority' => $this->resource['toPriority'] ?? null,
            'fromTitle' => $this->resource['fromTitle'] ?? null,
            'toTitle' => $this->resource['toTitle'] ?? null,
            'addedLabels' => $this->resource['addedLabels'] ?? [],
            'removedLabels' => $this->resource['removedLabels'] ?? [],
        ];
    }
}
