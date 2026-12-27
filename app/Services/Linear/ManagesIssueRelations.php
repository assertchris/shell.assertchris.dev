<?php

namespace App\Services\Linear;

trait ManagesIssueRelations
{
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
}
