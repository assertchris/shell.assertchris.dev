<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearClientException;
use App\Exceptions\Linear\LinearNotFoundException;
use Illuminate\Validation\ValidationException;

trait ManagesIssueMutations
{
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
            $teamId = $this->getIssue($issueId)['team']['id'] ?? throw new LinearNotFoundException;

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
        $viewerId = $this->getViewer()['viewer']['id'] ?? throw new LinearNotFoundException;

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
            throw new LinearClientException(502, 'Linear did not apply the change.');
        }

        return $payload[$key];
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
