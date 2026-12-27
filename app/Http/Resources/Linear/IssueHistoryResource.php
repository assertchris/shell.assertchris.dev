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
        $entry = $this->resource;

        return [
            'id' => $entry['id'] ?? null,
            'created_at' => $entry['createdAt'] ?? null,
            'updated_at' => $entry['updatedAt'] ?? null,
            'archived' => $entry['archived'] ?? null,
            'actor' => $this->user($entry['actor'] ?? null),
            'from_state' => $this->state($entry['fromState'] ?? null),
            'to_state' => $this->state($entry['toState'] ?? null),
            'from_assignee' => $this->user($entry['fromAssignee'] ?? null),
            'to_assignee' => $this->user($entry['toAssignee'] ?? null),
            'from_parent' => $this->parent($entry['fromParent'] ?? null),
            'to_parent' => $this->parent($entry['toParent'] ?? null),
            'from_priority' => $entry['fromPriority'] ?? null,
            'to_priority' => $entry['toPriority'] ?? null,
            'from_title' => $entry['fromTitle'] ?? null,
            'to_title' => $entry['toTitle'] ?? null,
            'added_labels' => $this->labels($entry['addedLabels'] ?? []),
            'removed_labels' => $this->labels($entry['removedLabels'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $user
     */
    private function user(?array $user): ?UserResource
    {
        return $user === null ? null : new UserResource($user);
    }

    /**
     * @param  array<string, mixed>|null  $state
     * @return array<string, mixed>|null
     */
    private function state(?array $state): ?array
    {
        if ($state === null) {
            return null;
        }

        return [
            'id' => $state['id'] ?? null,
            'name' => $state['name'] ?? null,
            'type' => $state['type'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $parent
     * @return array<string, mixed>|null
     */
    private function parent(?array $parent): ?array
    {
        if ($parent === null) {
            return null;
        }

        return [
            'id' => $parent['id'] ?? null,
            'identifier' => $parent['identifier'] ?? null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $labels
     * @return array<int, array<string, mixed>>
     */
    private function labels(array $labels): array
    {
        return array_map(fn (array $label) => [
            'id' => $label['id'] ?? null,
            'name' => $label['name'] ?? null,
            'color' => $label['color'] ?? null,
        ], $labels);
    }
}
