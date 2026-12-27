<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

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
