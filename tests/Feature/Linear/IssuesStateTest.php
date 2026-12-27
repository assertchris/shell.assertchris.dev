<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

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
