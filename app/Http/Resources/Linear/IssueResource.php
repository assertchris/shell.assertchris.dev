<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IssueResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $issue = $this->resource;

        $data = [
            'id' => $issue['id'],
            'identifier' => $issue['identifier'] ?? null,
            'title' => $issue['title'] ?? null,
            'url' => $issue['url'] ?? null,
            'priority' => $issue['priority'] ?? null,
            'priority_label' => $issue['priorityLabel'] ?? null,
            'state' => $this->mapped($issue, 'state', ['id', 'name', 'type']),
            'team' => $this->mapped($issue, 'team', ['id', 'key', 'name']),
            'created_at' => $issue['createdAt'] ?? null,
            'updated_at' => $issue['updatedAt'] ?? null,
            'archived_at' => $issue['archivedAt'] ?? null,
        ];

        if (array_key_exists('description', $issue)) {
            $data['description'] = $issue['description'];
        }

        if (array_key_exists('labels', $issue)) {
            $data['labels'] = array_map(
                fn (array $label) => ['id' => $label['id'], 'name' => $label['name'] ?? null, 'color' => $label['color'] ?? null],
                $issue['labels']['nodes'] ?? [],
            );
        }

        foreach (['assignee' => ['id', 'name', 'display_name' => 'displayName'], 'cycle' => ['id', 'number', 'name'], 'project' => ['id', 'name'], 'parent' => ['id', 'identifier', 'title']] as $key => $fields) {
            if (array_key_exists($key, $issue)) {
                $data[$key] = $this->mapped($issue, $key, $fields);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $issue
     * @param  array<int|string, string>  $fields
     * @return array<string, mixed>|null
     */
    private function mapped(array $issue, string $key, array $fields): ?array
    {
        if (empty($issue[$key])) {
            return null;
        }

        return collect($fields)
            ->mapWithKeys(fn (string $upstream, int|string $name) => [is_int($name) ? $upstream : $name => $issue[$key][$upstream] ?? null])
            ->all();
    }
}
