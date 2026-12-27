<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearClientException;

trait ManagesComments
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
}
