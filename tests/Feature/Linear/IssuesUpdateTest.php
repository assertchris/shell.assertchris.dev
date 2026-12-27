<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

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
