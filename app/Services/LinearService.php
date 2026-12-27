<?php

namespace App\Services;

use AC\LaravelTaggedCache\TaggedCache;
use App\Exceptions\Linear\LinearNotFoundException;
use App\Models\Account;
use App\Services\Linear\ManagesAttachments;
use App\Services\Linear\ManagesComments;
use App\Services\Linear\ManagesDirectory;
use App\Services\Linear\ManagesIssueHistory;
use App\Services\Linear\ManagesIssueMutations;
use App\Services\Linear\ManagesIssueRelations;
use App\Services\Linear\ManagesIssues;
use App\Services\Linear\ManagesLabels;
use App\Services\Linear\ManagesSubIssues;

class LinearService
{
    use ManagesAttachments;
    use ManagesComments;
    use ManagesDirectory;
    use ManagesIssueHistory;
    use ManagesIssueMutations;
    use ManagesIssueRelations;
    use ManagesIssues;
    use ManagesLabels;
    use ManagesSubIssues;

    public function __construct(private Account $account) {}

    public const DEFAULT_PAGE_SIZE = 50;

    public const MAX_PAGE_SIZE = 100;

    protected function client(): LinearClient
    {
        return new LinearClient($this->account->linear_api_token);
    }

    /** @return string[] */
    protected function tags(): array
    {
        return ['linear', "linear:{$this->account->id}"];
    }

    protected function issueTag(string $issueId): string
    {
        return "linear:{$this->account->id}:issue:{$issueId}";
    }

    protected function issueListTag(): string
    {
        return "linear:{$this->account->id}:issues";
    }

    protected function staticTag(): string
    {
        return "linear:{$this->account->id}:static";
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{first: int, after: ?string}
     */
    public function pagination(array $params): array
    {
        $first = (int) ($params['first'] ?? self::DEFAULT_PAGE_SIZE);

        return [
            'first' => max(1, min($first, self::MAX_PAGE_SIZE)),
            'after' => isset($params['after']) && $params['after'] !== '' ? (string) $params['after'] : null,
        ];
    }

    /**
     * Normalise a GraphQL connection into nodes plus page info.
     *
     * @param  array<string, mixed>|null  $connection
     * @return array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}}
     */
    protected function page(?array $connection): array
    {
        return [
            'nodes' => $connection['nodes'] ?? [],
            'pageInfo' => [
                'hasNextPage' => (bool) ($connection['pageInfo']['hasNextPage'] ?? false),
                'endCursor' => $connection['pageInfo']['endCursor'] ?? null,
            ],
        ];
    }

    /**
     * @param  array{hasNextPage: bool, endCursor: ?string}  $pageInfo
     * @return array{meta: array{next_cursor: ?string, has_next_page: bool}}
     */
    public static function pageMeta(array $pageInfo): array
    {
        return ['meta' => [
            'next_cursor' => $pageInfo['hasNextPage'] ? ($pageInfo['endCursor'] ?? null) : null,
            'has_next_page' => (bool) $pageInfo['hasNextPage'],
        ]];
    }

    /**
     * Run a GraphQL query through the tagged cache.
     *
     * @param  string[]  $extraTags
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    protected function cachedQuery(array $extraTags, array $context, int $ttl, string $query, array $variables = []): array
    {
        return TaggedCache::for(
            tags: [...$this->tags(), ...$extraTags],
            context: [...$context, 'variables' => $variables],
        )->remember($ttl, fn () => $this->client()->query($query, $variables));
    }

    /**
     * Cache a read of issue-list style data (lists, search).
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    protected function cachedIssueList(array $context, string $query, array $variables = []): array
    {
        return $this->cachedQuery([$this->issueListTag()], $context, config('cache.ttl.linear.issue'), $query, $variables);
    }

    /**
     * Cache a read that belongs to a single issue (get, comments, history, children, attachments).
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    protected function cachedIssueData(string $issueId, array $context, string $query, array $variables = []): array
    {
        return $this->cachedQuery([$this->issueTag($issueId)], $context, config('cache.ttl.linear.issue'), $query, $variables);
    }

    /**
     * Cache a static lookup (teams, workflow states, labels, users).
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    protected function cachedStatic(array $context, string $query, array $variables = []): array
    {
        return $this->cachedQuery([$this->staticTag()], $context, config('cache.ttl.linear.static'), $query, $variables);
    }

    /**
     * Run an uncached GraphQL mutation.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    protected function mutate(string $mutation, array $variables = []): array
    {
        return $this->client()->query($mutation, $variables);
    }

    /**
     * Resolve a human identifier (ENG-123) or UUID to the issue UUID.
     */
    public function resolveIssueId(string $identifier): string
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $identifier) === 1) {
            return strtolower($identifier);
        }

        $data = TaggedCache::for(
            tags: $this->tags(),
            context: ['type' => 'issue-identifier', 'identifier' => strtoupper($identifier)],
        )->remember(config('cache.ttl.linear.issue'), fn () => $this->client()->query(<<<'GRAPHQL'
            query IssueId($id: String!) {
                issue(id: $id) {
                    id
                }
            }
            GRAPHQL, ['id' => $identifier]));

        if (empty($data['issue']['id'])) {
            throw new LinearNotFoundException;
        }

        return $data['issue']['id'];
    }

    /**
     * Flush the account-wide issue lists plus one issue's own entries.
     */
    public function flushIssue(string $issueId): void
    {
        TaggedCache::for(tags: [$this->issueTag($issueId)])->flush();
        $this->flushIssueLists();
    }

    public function flushIssueLists(): void
    {
        TaggedCache::for(tags: [$this->issueListTag()])->flush();
    }

    public function flushStatic(): void
    {
        TaggedCache::for(tags: [$this->staticTag()])->flush();
    }

    /** @return array<string, mixed> */
    public function getViewer(): array
    {
        return TaggedCache::for(
            tags: [...$this->tags(), $this->staticTag()],
            context: ['type' => 'viewer'],
        )->remember(config('cache.ttl.linear.static'), fn () => $this->client()->query(<<<'GRAPHQL'
            query Viewer {
                viewer {
                    id
                    name
                    displayName
                    email
                    teams {
                        nodes {
                            id
                            key
                            name
                        }
                    }
                }
            }
            GRAPHQL));
    }

    public function flushAccountCache(): void
    {
        TaggedCache::for(tags: ["linear:{$this->account->id}"])->flush();
    }
}
