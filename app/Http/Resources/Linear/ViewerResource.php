<?php

namespace App\Http\Resources\Linear;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ViewerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $this->resource['viewer'] ?? $this->resource;

        return [
            'id' => $viewer['id'],
            'name' => $viewer['name'] ?? null,
            'display_name' => $viewer['displayName'] ?? null,
            'email' => $viewer['email'] ?? null,
            'teams' => array_map(fn (array $team) => [
                'id' => $team['id'],
                'key' => $team['key'] ?? null,
                'name' => $team['name'] ?? null,
            ], $viewer['teams']['nodes'] ?? []),
        ];
    }
}
