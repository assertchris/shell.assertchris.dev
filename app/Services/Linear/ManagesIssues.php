<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearClientException;
use App\Services\LinearService;
use Illuminate\Validation\ValidationException;

/**
 * Batch A: teams, workflow states, users and issue core methods.
 * Relies on the shared helpers declared in {@see LinearService}.
 */
trait ManagesIssues
{
    /** @var string[] */
    public const ISSUE_INCLUDES = ['description', 'labels', 'assignee', 'cycle', 'project', 'parent'];

    /** @var string[] */
    public const DEFAULT_STATE_TYPES = ['backlog', 'unstarted', 'started'];

    /**
     * @param  string[]  $include
     */
    protected function issueFields(array $include = []): string
    {
        $fields = [
            'id', 'identifier', 'title', 'url', 'priority', 'priorityLabel', 'createdAt', 'updatedAt', 'archivedAt',
            'state { id name type }',
            'team { id key name }',
        ];

        $optional = [
            'description' => 'description',
            'labels' => 'labels { nodes { id name color } }',
            'assignee' => 'assignee { id name displayName }',
            'cycle' => 'cycle { id number name }',
            'project' => 'project { id name }',
            'parent' => 'parent { id identifier title }',
        ];

        foreach ($include as $name) {
            if (isset($optional[$name])) {
                $fields[] = $optional[$name];
            }
        }

        return implode("\n", $fields);
    }

    /**
     * @param  string[]  $include
     * @return string[]
     */
    protected function normaliseInclude(array $include): array
    {
        $include = array_values(array_intersect(self::ISSUE_INCLUDES, $include));
        sort($include);

        return $include;
    }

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
            abort(404);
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

        abort(404);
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

    /**
     * The viewer's assigned issues.
     *
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listMyIssues(array $params): array
    {
        $pagination = $this->pagination($params);
        $include = $this->normaliseInclude($params['include'] ?? []);
        $stateTypes = $params['state_types'] ?? self::DEFAULT_STATE_TYPES;
        $filter = ['state' => ['type' => ['in' => array_values($stateTypes)]]];

        if (! empty($params['team'])) {
            $filter['team'] = $this->teamFilter((string) $params['team']);
        }

        if (isset($params['priority'])) {
            $filter['priority'] = ['eq' => (int) $params['priority']];
        }

        $context = [
            'type' => 'my-issues',
            'state_types' => $stateTypes,
            'team' => $params['team'] ?? null,
            'priority' => $params['priority'] ?? null,
            'include' => $include,
            ...$pagination,
        ];

        $data = $this->cachedIssueList($context, <<<GRAPHQL
            query MyIssues(\$first: Int, \$after: String, \$filter: IssueFilter) {
                viewer {
                    assignedIssues(first: \$first, after: \$after, filter: \$filter) {
                        nodes {
                            {$this->issueFields($include)}
                        }
                        pageInfo {
                            hasNextPage
                            endCursor
                        }
                    }
                }
            }
            GRAPHQL, [...$pagination, 'filter' => $filter]);

        return $this->page($data['viewer']['assignedIssues'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function searchIssues(array $params): array
    {
        $pagination = $this->pagination($params);
        $include = $this->normaliseInclude($params['include'] ?? []);
        $term = (string) ($params['q'] ?? '');
        $filter = [];

        if (! empty($params['team'])) {
            $filter['team'] = $this->teamFilter((string) $params['team']);
        }

        if (! empty($params['assignee'])) {
            $filter['assignee'] = ['id' => ['eq' => (string) $params['assignee']]];
        }

        if (! empty($params['state'])) {
            $state = (string) $params['state'];
            $filter['state'] = $this->isUuid($state) ? ['id' => ['eq' => $state]] : ['name' => ['eqIgnoreCase' => $state]];
        }

        if (! empty($params['label'])) {
            $label = (string) $params['label'];
            $filter['labels'] = ['some' => $this->isUuid($label) ? ['id' => ['eq' => $label]] : ['name' => ['eqIgnoreCase' => $label]]];
        }

        if (isset($params['priority'])) {
            $filter['priority'] = ['eq' => (int) $params['priority']];
        }

        if (! empty($params['cycle'])) {
            $filter['cycle'] = ['id' => ['eq' => (string) $params['cycle']]];
        }

        if (! empty($params['project'])) {
            $filter['project'] = ['id' => ['eq' => (string) $params['project']]];
        }

        $context = ['type' => 'search-issues', 'q' => $term, 'filter' => $filter, 'include' => $include, ...$pagination];
        $fields = $this->issueFields($include);

        if ($term !== '') {
            $data = $this->cachedIssueList($context, <<<GRAPHQL
                query SearchIssues(\$term: String!, \$first: Int, \$after: String, \$filter: IssueFilter) {
                    searchIssues(term: \$term, first: \$first, after: \$after, filter: \$filter) {
                        nodes {
                            {$fields}
                        }
                        pageInfo {
                            hasNextPage
                            endCursor
                        }
                    }
                }
                GRAPHQL, [...$pagination, 'term' => $term, ...($filter === [] ? [] : ['filter' => $filter])]);

            return $this->page($data['searchIssues'] ?? null);
        }

        $data = $this->cachedIssueList($context, <<<GRAPHQL
            query Issues(\$first: Int, \$after: String, \$filter: IssueFilter) {
                issues(first: \$first, after: \$after, filter: \$filter) {
                    nodes {
                        {$fields}
                    }
                    pageInfo {
                        hasNextPage
                        endCursor
                    }
                }
            }
            GRAPHQL, [...$pagination, ...($filter === [] ? [] : ['filter' => $filter])]);

        return $this->page($data['issues'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    protected function teamFilter(string $team): array
    {
        return $this->isUuid($team)
            ? ['id' => ['eq' => $team]]
            : ['key' => ['eqIgnoreCase' => $team]];
    }

    /**
     * @param  string[]  $include
     * @return array<string, mixed>
     */
    public function getIssue(string $identifier, array $include = []): array
    {
        $include = $this->normaliseInclude($include);
        $issueId = $this->resolveIssueId($identifier);

        $data = $this->cachedIssueData($issueId, ['type' => 'issue', 'id' => $issueId, 'include' => $include], <<<GRAPHQL
            query Issue(\$id: String!) {
                issue(id: \$id) {
                    {$this->issueFields($include)}
                }
            }
            GRAPHQL, ['id' => $issueId]);

        if (empty($data['issue'])) {
            abort(404);
        }

        return $data['issue'];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function createIssue(array $input): array
    {
        $input['team_id'] = isset($input['team_id']) ? $this->resolveTeamId((string) $input['team_id']) : $this->defaultTeamId();

        if (! empty($input['parent_id'])) {
            $input['parent_id'] = $this->resolveIssueId((string) $input['parent_id']);
        }

        $data = $this->mutate(<<<GRAPHQL
            mutation IssueCreate(\$input: IssueCreateInput!) {
                issueCreate(input: \$input) {
                    success
                    issue {
                        {$this->issueFields(self::ISSUE_INCLUDES)}
                    }
                }
            }
            GRAPHQL, ['input' => $this->issueInput($input)]);

        $this->flushIssueLists();

        if (! empty($input['parent_id'])) {
            $this->flushIssue($input['parent_id']);
        }

        return $this->mutationIssue($data['issueCreate'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function updateIssue(string $identifier, array $input): array
    {
        $issueId = $this->resolveIssueId($identifier);
        $affectedParentIds = [];

        if (array_key_exists('parent_id', $input)) {
            if (! empty($input['parent_id'])) {
                $input['parent_id'] = $this->resolveIssueId((string) $input['parent_id']);
                $affectedParentIds[] = $input['parent_id'];
            }

            $current = $this->mutate(<<<'GRAPHQL'
                query IssueParent($id: String!) {
                    issue(id: $id) {
                        parent { id }
                    }
                }
                GRAPHQL, ['id' => $issueId]);

            $affectedParentIds[] = $current['issue']['parent']['id'] ?? null;
        }

        $result = $this->runIssueUpdate($issueId, $this->issueInput($input));

        foreach (array_unique(array_filter($affectedParentIds)) as $parentId) {
            $this->flushIssue($parentId);
        }

        return $result;
    }

    /**
     * Move an issue to a workflow state by name (within the issue's team) or by id.
     *
     * @return array<string, mixed>
     */
    public function moveIssue(string $identifier, ?string $stateName, ?string $stateId): array
    {
        $issueId = $this->resolveIssueId($identifier);

        if ($stateId === null) {
            $teamId = $this->getIssue($issueId)['team']['id'] ?? abort(404);

            foreach ($this->workflowStatesForTeamId($teamId) as $state) {
                if (strcasecmp((string) ($state['name'] ?? ''), (string) $stateName) === 0) {
                    $stateId = $state['id'];

                    break;
                }
            }

            if ($stateId === null) {
                throw ValidationException::withMessages(['state' => "No workflow state named \"{$stateName}\" exists for this issue's team."]);
            }
        }

        return $this->runIssueUpdate($issueId, ['stateId' => $stateId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function assignIssue(string $identifier, ?string $assigneeId): array
    {
        return $this->runIssueUpdate($this->resolveIssueId($identifier), ['assigneeId' => $assigneeId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function assignIssueToViewer(string $identifier): array
    {
        $viewerId = $this->getViewer()['viewer']['id'] ?? abort(404);

        return $this->assignIssue($identifier, $viewerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function archiveIssue(string $identifier): array
    {
        return $this->runArchiveMutation($identifier, 'issueArchive', 'IssueArchive');
    }

    /**
     * @return array<string, mixed>
     */
    public function unarchiveIssue(string $identifier): array
    {
        return $this->runArchiveMutation($identifier, 'issueUnarchive', 'IssueUnarchive');
    }

    /**
     * @return array<string, mixed>
     */
    protected function runArchiveMutation(string $identifier, string $field, string $operation): array
    {
        $issueId = $this->resolveIssueId($identifier);

        $data = $this->mutate(<<<GRAPHQL
            mutation {$operation}(\$id: String!) {
                {$field}(id: \$id) {
                    success
                    entity {
                        {$this->issueFields(self::ISSUE_INCLUDES)}
                    }
                }
            }
            GRAPHQL, ['id' => $issueId]);

        $this->flushIssue($issueId);

        return $this->mutationIssue($data[$field] ?? null, 'entity');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function runIssueUpdate(string $issueId, array $input): array
    {
        $data = $this->mutate(<<<GRAPHQL
            mutation IssueUpdate(\$id: String!, \$input: IssueUpdateInput!) {
                issueUpdate(id: \$id, input: \$input) {
                    success
                    issue {
                        {$this->issueFields(self::ISSUE_INCLUDES)}
                    }
                }
            }
            GRAPHQL, ['id' => $issueId, 'input' => $input]);

        $this->flushIssue($issueId);

        return $this->mutationIssue($data['issueUpdate'] ?? null);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    protected function mutationIssue(?array $payload, string $key = 'issue'): array
    {
        if (empty($payload['success']) || empty($payload[$key])) {
            throw new LinearClientException(200, 'Linear did not apply the change.');
        }

        return $payload[$key];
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

    /**
     * Map snake_case request fields to Linear's camelCase mutation input.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function issueInput(array $input): array
    {
        $map = [
            'team_id' => 'teamId',
            'title' => 'title',
            'description' => 'description',
            'assignee_id' => 'assigneeId',
            'state_id' => 'stateId',
            'priority' => 'priority',
            'label_ids' => 'labelIds',
            'cycle_id' => 'cycleId',
            'project_id' => 'projectId',
            'parent_id' => 'parentId',
        ];

        $mapped = [];

        foreach ($map as $from => $to) {
            if (array_key_exists($from, $input)) {
                $mapped[$to] = $input[$from];
            }
        }

        return $mapped;
    }
}
