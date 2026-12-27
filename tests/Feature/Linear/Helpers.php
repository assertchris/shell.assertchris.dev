<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const LINEAR_ISSUE_UUID = '22222222-2222-2222-2222-222222222222';

/** @return array{0: Account, 1: array<string, string>} */
function linearIssuesSetup(): array
{
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();

    return [$account, ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken]];
}

/** @return array<string, mixed> */
function linearVars(Request $request): array
{
    return json_decode(json_encode($request['variables'] ?? []), true);
}

/** @return array<string, mixed> */
function linearIssueNode(array $overrides = []): array
{
    return [
        'id' => LINEAR_ISSUE_UUID,
        'identifier' => 'ENG-1',
        'title' => 'Fix it',
        'url' => 'https://linear.app/x/issue/ENG-1',
        'priority' => 2,
        'priorityLabel' => 'High',
        'createdAt' => '2026-01-01T00:00:00Z',
        'updatedAt' => '2026-01-02T00:00:00Z',
        'archivedAt' => null,
        'state' => ['id' => 's-1', 'name' => 'Todo', 'type' => 'unstarted'],
        'team' => ['id' => 't-1', 'key' => 'ENG', 'name' => 'Engineering'],
        ...$overrides,
    ];
}

/** @return array<string, mixed> */
function linearIssueResource(array $overrides = []): array
{
    return [
        'id' => LINEAR_ISSUE_UUID,
        'identifier' => 'ENG-1',
        'title' => 'Fix it',
        'url' => 'https://linear.app/x/issue/ENG-1',
        'priority' => 2,
        'priority_label' => 'High',
        'state' => ['id' => 's-1', 'name' => 'Todo', 'type' => 'unstarted'],
        'team' => ['id' => 't-1', 'key' => 'ENG', 'name' => 'Engineering'],
        'created_at' => '2026-01-01T00:00:00Z',
        'updated_at' => '2026-01-02T00:00:00Z',
        'archived_at' => null,
        ...$overrides,
    ];
}

/** @return array<string, mixed> */
function linearConnection(array $nodes, bool $hasNext = false): array
{
    return ['nodes' => $nodes, 'pageInfo' => ['hasNextPage' => $hasNext, 'endCursor' => 'cur-1']];
}

function linearViewerData(int $teams = 1): array
{
    $nodes = [['id' => 't-1', 'key' => 'ENG', 'name' => 'Engineering'], ['id' => 't-2', 'key' => 'OPS', 'name' => 'Operations']];

    return ['data' => ['viewer' => ['id' => 'me-1', 'teams' => ['nodes' => array_slice($nodes, 0, $teams)]]]];
}

/**
 * Fakes every Linear GraphQL call with one response (a Http::response(), sequence or closure).
 */
function fakeLinear(mixed $response): void
{
    Http::fake(['https://api.linear.app/*' => $response]);
}

/**
 * Fakes Linear by GraphQL operation: the first needle found in the query wins, anything else gets empty data.
 *
 * @param  array<string, array<string, mixed>>  $responses  keyed by a substring of the GraphQL operation
 */
function fakeLinearOperations(array $responses): void
{
    fakeLinear(function (Request $request) use ($responses) {
        foreach ($responses as $needle => $data) {
            if (str_contains($request['query'], $needle)) {
                return Http::response(['data' => $data], 200);
            }
        }

        return Http::response(['data' => []], 200);
    });
}
