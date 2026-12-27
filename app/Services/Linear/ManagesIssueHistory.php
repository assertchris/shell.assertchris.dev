<?php

namespace App\Services\Linear;

trait ManagesIssueHistory
{
    private const HISTORY_FIELDS = <<<'GRAPHQL'
        id
        createdAt
        updatedAt
        archived
        actor { id name displayName email }
        fromState { id name type }
        toState { id name type }
        fromAssignee { id name displayName email }
        toAssignee { id name displayName email }
        fromParent { id identifier }
        toParent { id identifier }
        fromPriority
        toPriority
        fromTitle
        toTitle
        addedLabels { id name color }
        removedLabels { id name color }
        GRAPHQL;

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listHistory(string $identifier, array $params): array
    {
        return $this->cachedRelationConnection('history', self::HISTORY_FIELDS, $identifier, $params);
    }
}
