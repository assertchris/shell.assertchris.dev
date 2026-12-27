<?php

namespace App\Services\Linear;

use App\Exceptions\Linear\LinearNotFoundException;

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
            throw new LinearNotFoundException;
        }

        return $data['issue'];
    }
}
