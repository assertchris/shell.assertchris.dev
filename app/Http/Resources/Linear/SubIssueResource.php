<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubIssueResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'] ?? null,
            'identifier' => $this->resource['identifier'] ?? null,
            'title' => $this->resource['title'] ?? null,
            'url' => $this->resource['url'] ?? null,
            'priority' => $this->resource['priority'] ?? null,
            'state' => isset($this->resource['state']) ? new WorkflowStateResource($this->resource['state']) : null,
            'assignee' => isset($this->resource['assignee']) ? new UserResource($this->resource['assignee']) : null,
            'parent_id' => $this->resource['parent']['id'] ?? null,
        ];
    }
}
