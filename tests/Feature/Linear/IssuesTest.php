<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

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

test('my issues defaults to open work and returns paging meta', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['viewer' => ['assignedIssues' => linearConnection([linearIssueNode()], true)]]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues", $headers)
        ->assertOk()
        ->assertExactJson([
            'data' => [linearIssueResource()],
            'meta' => ['next_cursor' => 'cur-1', 'has_next_page' => true],
        ]);

    Http::assertSent(fn (Request $request) => linearVars($request)['first'] === 50
        && linearVars($request)['filter']['state']['type']['in'] === ['backlog', 'unstarted', 'started']);
});

test('my issues applies state type, team and priority filters and a capped page size', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['viewer' => ['assignedIssues' => linearConnection([])]]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues?state_types[]=completed&state_types[]=started&team=eng&priority=1&first=999&after=abc", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => linearVars($request)['first'] === 100
        && linearVars($request)['after'] === 'abc'
        && linearVars($request)['filter']['state']['type']['in'] === ['completed', 'started']
        && linearVars($request)['filter']['team'] === ['key' => ['eqIgnoreCase' => 'eng']]
        && linearVars($request)['filter']['priority'] === ['eq' => 1]);
});

test('my issues validates filters', function () {
    Http::fake();
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues?state_types[]=bogus&priority=9&include=nonsense", $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['state_types.0', 'priority', 'include.0']);
    Http::assertNothingSent();
});

test('my issues is cached per filter and cursor', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['viewer' => ['assignedIssues' => linearConnection([linearIssueNode()])]]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues?priority=1", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues?priority=1", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/issues?priority=2", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues?priority=2&after=zzz", $headers)->assertOk();
    Http::assertSentCount(3);
});

test('search uses full text search with filters', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['searchIssues' => linearConnection([linearIssueNode()])]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/search?q=login&state=Todo&label=bug&assignee=u-1&priority=2&cycle=c-1&project=p-1&team=ENG", $headers)
        ->assertOk()
        ->assertJsonPath('data.0.identifier', 'ENG-1')
        ->assertJsonPath('meta.has_next_page', false);

    Http::assertSent(function (Request $request) {
        $filter = linearVars($request)['filter'];

        return linearVars($request)['term'] === 'login'
            && $filter['state'] === ['name' => ['eqIgnoreCase' => 'Todo']]
            && $filter['labels'] === ['some' => ['name' => ['eqIgnoreCase' => 'bug']]]
            && $filter['assignee'] === ['id' => ['eq' => 'u-1']]
            && $filter['priority'] === ['eq' => 2]
            && $filter['cycle'] === ['id' => ['eq' => 'c-1']]
            && $filter['project'] === ['id' => ['eq' => 'p-1']]
            && $filter['team'] === ['key' => ['eqIgnoreCase' => 'ENG']];
    });
});

test('search without text lists issues by filter and is cached', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['issues' => linearConnection([linearIssueNode()])]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/search?assignee=u-1", $headers)->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/{$account->id}/linear/issues/search?assignee=u-1", $headers)->assertOk();

    Http::assertSentCount(1);
});

test('search validates input', function () {
    Http::fake();
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/search?priority=7&first=abc", $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['priority', 'first']);
});

test('get issue by identifier resolves then reads and is cached', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(['data' => ['issue' => ['id' => LINEAR_ISSUE_UUID]]], 200)
        ->push(['data' => ['issue' => linearIssueNode()]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1", $headers)
        ->assertOk()
        ->assertExactJson(['data' => linearIssueResource()]);
    $this->getJson("/api/{$account->id}/linear/issues/ENG-1", $headers)->assertOk();

    Http::assertSentCount(2);
});

test('get issue by uuid skips identifier resolution', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['issue' => linearIssueNode()]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID, $headers)->assertOk();

    Http::assertSentCount(1);
});

test('get issue honours the include parameter', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['issue' => linearIssueNode([
        'description' => 'Details',
        'labels' => ['nodes' => [['id' => 'l-1', 'name' => 'bug', 'color' => '#f00']]],
        'assignee' => ['id' => 'u-1', 'name' => 'Ada', 'displayName' => 'ada', 'email' => 'secret'],
        'parent' => null,
    ])]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID.'?include=description,labels,assignee,parent', $headers)
        ->assertOk()
        ->assertJsonPath('data.description', 'Details')
        ->assertJsonPath('data.labels.0.name', 'bug')
        ->assertJsonPath('data.assignee', ['id' => 'u-1', 'name' => 'Ada', 'display_name' => 'ada'])
        ->assertJsonPath('data.parent', null);

    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'description') && str_contains($request['query'], 'labels {'));
});

test('get issue rejects an unknown include and 404s for a missing issue', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['issue' => null]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1?include=bogus", $headers)->assertUnprocessable();
    $this->getJson("/api/{$account->id}/linear/issues/ENG-404", $headers)->assertNotFound();
});

test('create issue defaults to the only viewer team', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(linearViewerData(1), 200)
        ->push(['data' => ['issueCreate' => ['success' => true, 'issue' => linearIssueNode()]]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();

    $this->postJson("/api/{$account->id}/linear/issues", ['title' => 'Fix it', 'priority' => 2, 'label_ids' => ['l-1']], $headers)
        ->assertCreated()
        ->assertJsonPath('data.identifier', 'ENG-1');

    Http::assertSent(fn (Request $request) => (linearVars($request)['input'] ?? null) === [
        'teamId' => 't-1', 'title' => 'Fix it', 'priority' => 2, 'labelIds' => ['l-1'],
    ]);
});

test('create issue with an explicit team skips the viewer lookup', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['issueCreate' => ['success' => true, 'issue' => linearIssueNode()]]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->postJson("/api/{$account->id}/linear/issues", ['title' => 'Fix it', 'team_id' => '99999999-9999-9999-9999-999999999999', 'assignee_id' => 'u-1', 'parent_id' => '88888888-8888-8888-8888-888888888888'], $headers)->assertCreated();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => linearVars($request)['input']['teamId'] === '99999999-9999-9999-9999-999999999999'
        && linearVars($request)['input']['assigneeId'] === 'u-1'
        && linearVars($request)['input']['parentId'] === '88888888-8888-8888-8888-888888888888');
});

test('create issue fails with team names and ids when the viewer has several teams', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearViewerData(2), 200)]);
    [$account, $headers] = linearIssuesSetup();

    $response = $this->postJson("/api/{$account->id}/linear/issues", ['title' => 'Fix it'], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('team_id');

    expect($response->json('errors.team_id.0'))->toContain('Engineering (t-1)')->toContain('Operations (t-2)');
    Http::assertSentCount(1);
});

test('create issue validates the title and priority', function () {
    Http::fake();
    [$account, $headers] = linearIssuesSetup();

    $this->postJson("/api/{$account->id}/linear/issues", ['priority' => 10], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'priority']);
    Http::assertNothingSent();
});

test('create issue busts cached issue lists', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(['data' => ['viewer' => ['assignedIssues' => linearConnection([])]]], 200)
        ->push(['data' => ['issueCreate' => ['success' => true, 'issue' => linearIssueNode()]]], 200)
        ->push(['data' => ['viewer' => ['assignedIssues' => linearConnection([linearIssueNode()])]]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues", $headers)->assertJsonCount(0, 'data');
    $this->postJson("/api/{$account->id}/linear/issues", ['title' => 'x', 'team_id' => LINEAR_ISSUE_UUID], $headers)->assertCreated();
    $this->getJson("/api/{$account->id}/linear/issues", $headers)->assertJsonCount(1, 'data');
});

test('update issue sends mapped fields and busts the issue and lists', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(['data' => ['issue' => linearIssueNode(['title' => 'Old'])]], 200)
        ->push(['data' => ['issueUpdate' => ['success' => true, 'issue' => linearIssueNode(['title' => 'New'])]]], 200)
        ->push(['data' => ['issue' => linearIssueNode(['title' => 'New'])]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();
    $url = "/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID;

    $this->getJson($url, $headers)->assertJsonPath('data.title', 'Old');
    $this->patchJson($url, ['title' => 'New', 'assignee_id' => null, 'cycle_id' => 'c-1'], $headers)->assertOk()->assertJsonPath('data.title', 'New');
    $this->getJson($url, $headers)->assertJsonPath('data.title', 'New');

    Http::assertSent(fn (Request $request) => (linearVars($request)['input'] ?? null) === ['title' => 'New', 'assigneeId' => null, 'cycleId' => 'c-1']
        && linearVars($request)['id'] === LINEAR_ISSUE_UUID);
});

test('update issue validates and rejects an empty body', function () {
    Http::fake();
    [$account, $headers] = linearIssuesSetup();
    $url = "/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID;

    $this->patchJson($url, ['priority' => 8], $headers)->assertUnprocessable()->assertJsonValidationErrors('priority');
    $this->patchJson($url, [], $headers)->assertUnprocessable();
    Http::assertNothingSent();
});

test('update issue surfaces a failed mutation as an error', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['issueUpdate' => ['success' => false, 'issue' => null]]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->patchJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID, ['title' => 'x'], $headers)->assertStatus(502);
});

test('move issue matches a state name case insensitively within the issue team', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(['data' => ['issue' => linearIssueNode()]], 200)
        ->push(['data' => ['team' => ['states' => ['nodes' => [
            ['id' => 's-1', 'name' => 'Todo', 'type' => 'unstarted'],
            ['id' => 's-2', 'name' => 'In Progress', 'type' => 'started'],
        ]]]]], 200)
        ->push(['data' => ['issueUpdate' => ['success' => true, 'issue' => linearIssueNode(['state' => ['id' => 's-2', 'name' => 'In Progress', 'type' => 'started']])]]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();

    $this->postJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID.'/move', ['state' => 'in progress'], $headers)
        ->assertOk()
        ->assertJsonPath('data.state.name', 'In Progress');

    Http::assertSent(fn (Request $request) => (linearVars($request)['input'] ?? null) === ['stateId' => 's-2']);
});

test('move issue accepts a state id directly', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['issueUpdate' => ['success' => true, 'issue' => linearIssueNode()]]], 200)]);
    [$account, $headers] = linearIssuesSetup();

    $this->postJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID.'/move', ['state_id' => 's-5'], $headers)->assertOk();

    Http::assertSentCount(1);
});

test('move issue fails validation for an unknown state name or missing input', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(['data' => ['issue' => linearIssueNode()]], 200)
        ->push(['data' => ['team' => ['states' => ['nodes' => [['id' => 's-1', 'name' => 'Todo', 'type' => 'unstarted']]]]]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();
    $url = "/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID.'/move';

    $this->postJson($url, ['state' => 'Nope'], $headers)->assertUnprocessable()->assertJsonValidationErrors('state');
    $this->postJson($url, [], $headers)->assertUnprocessable()->assertJsonValidationErrors(['state', 'state_id']);
});

test('assign, unassign and assign to me send the right assignee', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => [
        'issueUpdate' => ['success' => true, 'issue' => linearIssueNode()],
        'viewer' => ['id' => 'me-1', 'teams' => ['nodes' => []]],
    ]], 200)]);
    [$account, $headers] = linearIssuesSetup();
    $base = "/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID;

    $this->postJson("{$base}/assign", ['assignee_id' => 'u-7'], $headers)->assertOk();
    $this->postJson("{$base}/unassign", [], $headers)->assertOk();
    $this->postJson("{$base}/assign-to-me", [], $headers)->assertOk();

    Http::assertSent(fn (Request $request) => (linearVars($request)['input'] ?? null) === ['assigneeId' => 'u-7']);
    Http::assertSent(fn (Request $request) => (linearVars($request)['input'] ?? null) === ['assigneeId' => null]);
    Http::assertSent(fn (Request $request) => (linearVars($request)['input'] ?? null) === ['assigneeId' => 'me-1']);
});

test('assign requires an assignee id', function () {
    Http::fake();
    [$account, $headers] = linearIssuesSetup();

    $this->postJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID.'/assign', [], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('assignee_id');
});

test('archive and unarchive call the matching mutations and bust the cache', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(['data' => ['issue' => linearIssueNode()]], 200)
        ->push(['data' => ['issueArchive' => ['success' => true, 'entity' => linearIssueNode(['archivedAt' => '2026-02-01T00:00:00Z'])]]], 200)
        ->push(['data' => ['issue' => linearIssueNode(['archivedAt' => '2026-02-01T00:00:00Z'])]], 200)
        ->push(['data' => ['issueUnarchive' => ['success' => true, 'entity' => linearIssueNode()]]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();
    $base = "/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID;

    $this->getJson($base, $headers)->assertJsonPath('data.archived_at', null);
    $this->postJson("{$base}/archive", [], $headers)->assertOk()->assertJsonPath('data.archived_at', '2026-02-01T00:00:00Z');
    $this->getJson($base, $headers)->assertJsonPath('data.archived_at', '2026-02-01T00:00:00Z');
    $this->postJson("{$base}/unarchive", [], $headers)->assertOk()->assertJsonPath('data.archived_at', null);

    Http::assertSent(fn (Request $request) => str_contains($request['query'] ?? '', 'issueArchive'));
    Http::assertSent(fn (Request $request) => str_contains($request['query'] ?? '', 'issueUnarchive'));
});

test('create issue resolves a team key and parent identifier to uuids', function () {
    Http::fake(['https://api.linear.app/*' => function (Request $request) {
        $query = $request['query'];

        if (str_contains($query, 'query Viewer')) {
            return Http::response(linearViewerData(2), 200);
        }

        if (str_contains($query, 'query IssueId')) {
            return Http::response(['data' => ['issue' => ['id' => LINEAR_ISSUE_UUID]]], 200);
        }

        return Http::response(['data' => ['issueCreate' => ['success' => true, 'issue' => linearIssueNode()]]], 200);
    }]);
    [$account, $headers] = linearIssuesSetup();

    $this->postJson("/api/{$account->id}/linear/issues", ['title' => 'Child', 'team_id' => 'OPS', 'parent_id' => 'ENG-12'], $headers)->assertCreated();

    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'IssueCreate')
        && linearVars($request)['input']['teamId'] === 't-2'
        && linearVars($request)['input']['parentId'] === LINEAR_ISSUE_UUID);
});

test('create issue with a parent busts the parent issue cache', function () {
    $parent = '77777777-7777-7777-7777-777777777777';
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(['data' => ['issue' => linearIssueNode(['title' => 'Parent v1'])]], 200)
        ->push(['data' => ['issueCreate' => ['success' => true, 'issue' => linearIssueNode()]]], 200)
        ->push(['data' => ['issue' => linearIssueNode(['title' => 'Parent v2'])]], 200),
    ]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/{$parent}", $headers)->assertJsonPath('data.title', 'Parent v1');
    $this->postJson("/api/{$account->id}/linear/issues", ['title' => 'Child', 'team_id' => LINEAR_ISSUE_UUID, 'parent_id' => $parent], $headers)->assertCreated();
    $this->getJson("/api/{$account->id}/linear/issues/{$parent}", $headers)->assertJsonPath('data.title', 'Parent v2');
});

test('update issue with a parent busts the new and previous parent caches', function () {
    $oldParent = '66666666-6666-6666-6666-666666666666';
    $newParent = '55555555-5555-5555-5555-555555555555';
    $calls = [];

    Http::fake(['https://api.linear.app/*' => function (Request $request) use (&$calls, $oldParent) {
        $query = $request['query'];
        $id = linearVars($request)['id'] ?? null;

        if (str_contains($query, 'query IssueParent')) {
            return Http::response(['data' => ['issue' => ['parent' => ['id' => $oldParent]]]], 200);
        }

        if (str_contains($query, 'IssueUpdate')) {
            return Http::response(['data' => ['issueUpdate' => ['success' => true, 'issue' => linearIssueNode()]]], 200);
        }

        $calls[$id] = ($calls[$id] ?? 0) + 1;

        return Http::response(['data' => ['issue' => linearIssueNode(['title' => "v{$calls[$id]}"])]], 200);
    }]);
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/{$oldParent}", $headers)->assertJsonPath('data.title', 'v1');
    $this->getJson("/api/{$account->id}/linear/issues/{$newParent}", $headers)->assertJsonPath('data.title', 'v1');

    $this->patchJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID, ['parent_id' => $newParent], $headers)->assertOk();

    $this->getJson("/api/{$account->id}/linear/issues/{$oldParent}", $headers)->assertJsonPath('data.title', 'v2');
    $this->getJson("/api/{$account->id}/linear/issues/{$newParent}", $headers)->assertJsonPath('data.title', 'v2');
});

test('update issue rejects a body with no known fields', function () {
    Http::fake();
    [$account, $headers] = linearIssuesSetup();

    $this->patchJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID, ['foo' => 1], $headers)->assertUnprocessable();
    Http::assertNothingSent();
});

test('move, assign, unassign and assign to me bust the issue cache', function (string $action, array $body) {
    $update = ['data' => ['issueUpdate' => ['success' => true, 'issue' => linearIssueNode()]]];
    Http::fake(['https://api.linear.app/*' => function (Request $request) use ($update) {
        $query = $request['query'] ?? '';

        if (str_contains($query, 'issueUpdate')) {
            return Http::response($update, 200);
        }

        if (str_contains($query, 'Viewer')) {
            return Http::response(['data' => ['viewer' => ['id' => 'me-1', 'teams' => ['nodes' => []]]]], 200);
        }

        return Http::response(['data' => ['issue' => linearIssueNode()]], 200);
    }]);
    [$account, $headers] = linearIssuesSetup();
    $url = "/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID;
    $isIssueRead = fn (Request $request) => str_contains($request['query'] ?? '', 'issue(id') && ! str_contains($request['query'] ?? '', 'issueUpdate');

    $this->getJson($url, $headers)->assertOk();
    $this->getJson($url, $headers)->assertOk();
    expect(Http::recorded($isIssueRead))->toHaveCount(1);

    $this->postJson("{$url}/{$action}", $body, $headers)->assertOk();

    $this->getJson($url, $headers)->assertOk();
    expect(Http::recorded($isIssueRead))->toHaveCount(2);
})->with([
    'move' => ['move', ['state_id' => 's-5']],
    'assign' => ['assign', ['assignee_id' => 'u-7']],
    'unassign' => ['unassign', []],
    'assign to me' => ['assign-to-me', []],
]);
