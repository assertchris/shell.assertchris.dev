<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearNotFoundException;
use Illuminate\Validation\ValidationException;

trait ManagesDirectory
{
    protected function isUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    /**
     * Teams the viewer belongs to, optionally narrowed by name or key.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listTeams(?string $search = null): array
    {
        $teams = $this->getViewer()['viewer']['teams']['nodes'] ?? [];

        if ($search === null || $search === '') {
            return $teams;
        }

        return array_values(array_filter($teams, fn (array $team) => stripos((string) ($team['name'] ?? ''), $search) !== false
            || stripos((string) ($team['key'] ?? ''), $search) !== false));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listWorkflowStates(string $team): array
    {
        return $this->workflowStatesForTeamId($this->resolveTeamId($team));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function workflowStatesForTeamId(string $teamId): array
    {
        $data = $this->cachedStatic(['type' => 'workflow-states', 'team' => $teamId], <<<'GRAPHQL'
            query TeamStates($id: String!) {
                team(id: $id) {
                    states {
                        nodes {
                            id
                            name
                            type
                            position
                            color
                        }
                    }
                }
            }
            GRAPHQL, ['id' => $teamId]);

        if (empty($data['team'])) {
            throw new LinearNotFoundException;
        }

        return $data['team']['states']['nodes'] ?? [];
    }

    /**
     * Resolve a team key (ENG) or UUID to the team UUID using the viewer's teams.
     */
    protected function resolveTeamId(string $team): string
    {
        if ($this->isUuid($team)) {
            return strtolower($team);
        }

        foreach ($this->listTeams() as $candidate) {
            if (strcasecmp((string) ($candidate['key'] ?? ''), $team) === 0) {
                return $candidate['id'];
            }
        }

        throw new LinearNotFoundException;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listUsers(array $params): array
    {
        $pagination = $this->pagination($params);
        $search = (string) ($params['q'] ?? '');

        $variables = [...$pagination];

        if ($search !== '') {
            $variables['filter'] = ['or' => [
                ['name' => ['containsIgnoreCase' => $search]],
                ['displayName' => ['containsIgnoreCase' => $search]],
                ['email' => ['containsIgnoreCase' => $search]],
            ]];
        }

        $data = $this->cachedStatic(['type' => 'users', 'q' => $search, ...$pagination], <<<'GRAPHQL'
            query Users($first: Int, $after: String, $filter: UserFilter) {
                users(first: $first, after: $after, filter: $filter) {
                    nodes {
                        id
                        name
                        displayName
                        email
                        active
                    }
                    pageInfo {
                        hasNextPage
                        endCursor
                    }
                }
            }
            GRAPHQL, $variables);

        return $this->page($data['users'] ?? null);
    }

    protected function defaultTeamId(): string
    {
        $teams = $this->listTeams();

        if (count($teams) === 1) {
            return $teams[0]['id'];
        }

        $list = implode(', ', array_map(fn (array $team) => "{$team['name']} ({$team['id']})", $teams));

        throw ValidationException::withMessages([
            'team_id' => "The team_id field is required. Available teams: {$list}.",
        ]);
    }
}
