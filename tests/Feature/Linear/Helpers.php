<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Http\Client\Request;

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
