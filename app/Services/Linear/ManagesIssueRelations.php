<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearClientException;
use App\Exceptions\Linear\LinearNotFoundException;

trait ManagesIssueRelations
{
    private const COMMENT_FIELDS = <<<'GRAPHQL'
        id
        body
        url
        createdAt
        updatedAt
        parent { id }
        user { id name displayName email }
        GRAPHQL;

    private const LABEL_FIELDS = <<<'GRAPHQL'
        id
        name
        color
        description
        team { id key name }
        GRAPHQL;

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

    private const ATTACHMENT_FIELDS = <<<'GRAPHQL'
        id
        title
        subtitle
        url
        createdAt
        updatedAt
        creator { id name displayName email }
        GRAPHQL;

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
     * Read one paginated connection hanging off an issue, cached on the issue's tag.
     *
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    protected function cachedRelationConnection(string $field, string $fields, string $identifier, array $params): array
    {
        $issueId = $this->resolveIssueId($identifier);
        $pagination = $this->pagination($params);

        $data = $this->cachedIssueData($issueId, ['type' => "issue-{$field}", 'issue' => $issueId, ...$pagination], <<<GRAPHQL
            query IssueRelation(\$id: String!, \$first: Int, \$after: String) {
                issue(id: \$id) {
                    {$field}(first: \$first, after: \$after) {
                        nodes {
                            {$fields}
                        }
                        pageInfo {
                            hasNextPage
                            endCursor
                        }
                    }
                }
            }
            GRAPHQL, ['id' => $issueId, ...$pagination]);

        return $this->page($data['issue'][$field] ?? null);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listComments(string $identifier, array $params): array
    {
        return $this->cachedRelationConnection('comments', self::COMMENT_FIELDS, $identifier, $params);
    }

    /** @return array<string, mixed> */
    public function createComment(string $identifier, string $body, ?string $parentId): array
    {
        $issueId = $this->resolveIssueId($identifier);
        $input = ['issueId' => $issueId, 'body' => $body];

        if ($parentId !== null) {
            $input['parentId'] = $parentId;
        }

        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation CommentCreate($input: CommentCreateInput!) {
                commentCreate(input: $input) {
                    success
                    comment {
                        __FIELDS__
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::COMMENT_FIELDS]), ['input' => $input]);

        $this->flushIssue($issueId);

        return $data['commentCreate']['comment'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');
    }

    /** @return array<string, mixed> */
    public function updateComment(string $commentId, string $body): array
    {
        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation CommentUpdate($id: String!, $input: CommentUpdateInput!) {
                commentUpdate(id: $id, input: $input) {
                    success
                    comment {
                        __FIELDS__
                        issue { id }
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::COMMENT_FIELDS]), ['id' => $commentId, 'input' => ['body' => $body]]);

        $comment = $data['commentUpdate']['comment'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');

        $this->flushCommentIssue($comment['issue']['id'] ?? null);

        return $comment;
    }

    public function deleteComment(string $commentId): void
    {
        $lookup = $this->mutate(<<<'GRAPHQL'
            query CommentIssue($id: String!) {
                comment(id: $id) {
                    issue { id }
                }
            }
            GRAPHQL, ['id' => $commentId]);

        $this->mutate(<<<'GRAPHQL'
            mutation CommentDelete($id: String!) {
                commentDelete(id: $id) {
                    success
                }
            }
            GRAPHQL, ['id' => $commentId]);

        $this->flushCommentIssue($lookup['comment']['issue']['id'] ?? null);
    }

    protected function flushCommentIssue(?string $issueId): void
    {
        if ($issueId === null) {
            $this->flushAccountCache();

            return;
        }

        $this->flushIssue($issueId);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listLabels(array $params): array
    {
        $pagination = $this->pagination($params);
        $teamId = isset($params['team_id']) && $params['team_id'] !== '' ? (string) $params['team_id'] : null;
        $variables = [...$pagination];
        $filterArgument = '';
        $filterDefinition = '';

        if ($teamId !== null) {
            $variables['filter'] = ['or' => [
                ['team' => ['id' => ['eq' => $teamId]]],
                ['team' => ['null' => true]],
            ]];
            $filterArgument = ', filter: $filter';
            $filterDefinition = ', $filter: IssueLabelFilter';
        }

        $data = $this->cachedStatic(['type' => 'labels', 'team_id' => $teamId, ...$pagination], strtr(<<<'GRAPHQL'
            query Labels($first: Int, $after: String__FILTER_DEFINITION__) {
                issueLabels(first: $first, after: $after__FILTER_ARGUMENT__) {
                    nodes {
                        __FIELDS__
                    }
                    pageInfo {
                        hasNextPage
                        endCursor
                    }
                }
            }
            GRAPHQL, [
            '__FIELDS__' => self::LABEL_FIELDS,
            '__FILTER_DEFINITION__' => $filterDefinition,
            '__FILTER_ARGUMENT__' => $filterArgument,
        ]), $variables);

        return $this->page($data['issueLabels'] ?? null);
    }

    /** @return array<string, mixed> */
    public function createLabel(string $name, string $teamId, ?string $color): array
    {
        $input = ['name' => $name, 'teamId' => $teamId];

        if ($color !== null) {
            $input['color'] = $color;
        }

        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation IssueLabelCreate($input: IssueLabelCreateInput!) {
                issueLabelCreate(input: $input) {
                    success
                    issueLabel {
                        __FIELDS__
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::LABEL_FIELDS]), ['input' => $input]);

        $this->flushStatic();

        return $data['issueLabelCreate']['issueLabel'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');
    }

    /** @return array<int, array<string, mixed>> */
    public function addIssueLabel(string $identifier, string $labelId): array
    {
        return $this->changeIssueLabel('issueAddLabel', 'IssueAddLabel', $identifier, $labelId);
    }

    /** @return array<int, array<string, mixed>> */
    public function removeIssueLabel(string $identifier, string $labelId): array
    {
        return $this->changeIssueLabel('issueRemoveLabel', 'IssueRemoveLabel', $identifier, $labelId);
    }

    /** @return array<int, array<string, mixed>> */
    protected function changeIssueLabel(string $mutationField, string $operation, string $identifier, string $labelId): array
    {
        $issueId = $this->resolveIssueId($identifier);

        $data = $this->mutate(<<<GRAPHQL
            mutation {$operation}(\$id: String!, \$labelId: String!) {
                {$mutationField}(id: \$id, labelId: \$labelId) {
                    success
                    issue {
                        labels {
                            nodes {
                                id
                                name
                                color
                                description
                                team { id key name }
                            }
                        }
                    }
                }
            }
            GRAPHQL, ['id' => $issueId, 'labelId' => $labelId]);

        $this->flushIssue($issueId);

        return $data[$mutationField]['issue']['labels']['nodes'] ?? [];
    }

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

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listAttachments(string $identifier, array $params): array
    {
        return $this->cachedRelationConnection('attachments', self::ATTACHMENT_FIELDS, $identifier, $params);
    }

    /** @return array<string, mixed> */
    public function attachUrl(string $identifier, string $url, ?string $title): array
    {
        $issueId = $this->resolveIssueId($identifier);
        $variables = ['issueId' => $issueId, 'url' => $url];

        if ($title !== null) {
            $variables['title'] = $title;
        }

        $data = $this->mutate(strtr(<<<'GRAPHQL'
            mutation AttachmentLinkURL($issueId: String!, $url: String!, $title: String) {
                attachmentLinkURL(issueId: $issueId, url: $url, title: $title) {
                    success
                    attachment {
                        __FIELDS__
                    }
                }
            }
            GRAPHQL, ['__FIELDS__' => self::ATTACHMENT_FIELDS]), $variables);

        $this->flushIssue($issueId);

        return $data['attachmentLinkURL']['attachment'] ?? throw new LinearClientException(502, 'Linear did not apply the change.');
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    public function listHistory(string $identifier, array $params): array
    {
        return $this->cachedRelationConnection('history', self::HISTORY_FIELDS, $identifier, $params);
    }
}
