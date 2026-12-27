<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearClientException;
use App\Exceptions\Linear\LinearNotFoundException;

trait ManagesSubIssues
{
    private const SUB_ISSUE_FIELDS = <<<'GRAPHQL'
        id
        identifier
        title
        url
        priority
        state { id name type }
        assignee { id name displayName email }
        parent { id identifier }
        GRAPHQL;

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listChildren(string $identifier, array $params): array
    {
        return $this->cachedRelationConnection('children', self::SUB_ISSUE_FIELDS, $identifier, $params);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function createSubIssue(string $identifier, array $attributes): array
    {
        $parentId = $this->resolveIssueId($identifier);

        $parent = $this->cachedIssueData($parentId, ['type' => 'issue-team', 'issue' => $parentId], <<<'GRAPHQL'
            query IssueTeam($id: String!) {
                issue(id: $id) {
                    team { id }
                }
            }
            GRAPHQL, ['id' => $parentId]);

        $teamId = $parent['issue']['team']['id'] ?? throw new LinearNotFoundException;

        $input = [
            'teamId' => $teamId,
            'parentId' => $parentId,
            'title' => $attributes['title'],
        ];

        foreach (['description' => 'description', 'assignee_id' => 'assigneeId', 'priority' => 'priority'] as $key => $field) {
            if (isset($attributes[$key])) {
                $input[$field] = $attributes[$key];
            }
        }

        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation IssueCreate($input: IssueCreateInput!) {
                issueCreate(input: $input) {
                    success
                    issue {
                        __FIELDS__
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::SUB_ISSUE_FIELDS]), ['input' => $input]);

        $this->flushIssue($parentId);

        return $data['issueCreate']['issue'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');
    }

    /** @return array<string, mixed> */
    public function setParent(string $identifier, ?string $parentIdentifier): array
    {
        $issueId = $this->resolveIssueId($identifier);
        $newParentId = $parentIdentifier === null ? null : $this->resolveIssueId($parentIdentifier);

        $current = $this->mutate(<<<'GRAPHQL'
            query IssueParent($id: String!) {
                issue(id: $id) {
                    parent { id }
                }
            }
            GRAPHQL, ['id' => $issueId]);

        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation IssueSetParent($id: String!, $input: IssueUpdateInput!) {
                issueUpdate(id: $id, input: $input) {
                    success
                    issue {
                        __FIELDS__
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::SUB_ISSUE_FIELDS]), ['id' => $issueId, 'input' => ['parentId' => $newParentId]]);

        $this->flushIssue($issueId);

        foreach (array_filter([$newParentId, $current['issue']['parent']['id'] ?? null]) as $affectedParentId) {
            $this->flushIssue($affectedParentId);
        }

        return $data['issueUpdate']['issue'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');
    }
}
