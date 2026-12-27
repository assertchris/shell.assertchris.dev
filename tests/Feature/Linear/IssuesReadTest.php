<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('my issues defaults to open work and returns paging meta', function () {
    fakeLinear(Http::response(['data' => ['viewer' => ['assignedIssues' => linearConnection([linearIssueNode()], true)]]], 200));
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
    fakeLinear(Http::response(['data' => ['viewer' => ['assignedIssues' => linearConnection([])]]], 200));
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
    fakeLinear(Http::response(['data' => ['viewer' => ['assignedIssues' => linearConnection([linearIssueNode()])]]], 200));
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues?priority=1", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues?priority=1", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/issues?priority=2", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues?priority=2&after=zzz", $headers)->assertOk();
    Http::assertSentCount(3);
});

test('search uses full text search with filters', function () {
    fakeLinear(Http::response(['data' => ['searchIssues' => linearConnection([linearIssueNode()])]], 200));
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
    fakeLinear(Http::response(['data' => ['issues' => linearConnection([linearIssueNode()])]], 200));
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
    fakeLinear(Http::sequence()
        ->push(['data' => ['issue' => ['id' => LINEAR_ISSUE_UUID]]], 200)
        ->push(['data' => ['issue' => linearIssueNode()]], 200),
    );
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1", $headers)
        ->assertOk()
        ->assertExactJson(['data' => linearIssueResource()]);
    $this->getJson("/api/{$account->id}/linear/issues/ENG-1", $headers)->assertOk();

    Http::assertSentCount(2);
});

test('get issue by uuid skips identifier resolution', function () {
    fakeLinear(Http::response(['data' => ['issue' => linearIssueNode()]], 200));
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/".LINEAR_ISSUE_UUID, $headers)->assertOk();

    Http::assertSentCount(1);
});

test('get issue honours the include parameter', function () {
    fakeLinear(Http::response(['data' => ['issue' => linearIssueNode([
        'description' => 'Details',
        'labels' => ['nodes' => [['id' => 'l-1', 'name' => 'bug', 'color' => '#f00']]],
        'assignee' => ['id' => 'u-1', 'name' => 'Ada', 'displayName' => 'ada', 'email' => 'secret'],
        'parent' => null,
    ])]], 200));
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
    fakeLinear(Http::response(['data' => ['issue' => null]], 200));
    [$account, $headers] = linearIssuesSetup();

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1?include=bogus", $headers)->assertUnprocessable();
    $this->getJson("/api/{$account->id}/linear/issues/ENG-404", $headers)->assertNotFound();
});

test('linear pagination defaults to 50 and caps at 100 with a next cursor', function () {
    [$account, $headers] = linearIssuesSetup();
    fakeLinear(Http::response(['data' => ['viewer' => ['assignedIssues' => [
        'nodes' => [],
        'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor-1'],
    ]]]], 200));

    $this->getJson("/api/{$account->id}/linear/issues", $headers)
        ->assertOk()
        ->assertJsonPath('meta.next_cursor', 'cursor-1')
        ->assertJsonPath('meta.has_next_page', true);
    $this->getJson("/api/{$account->id}/linear/issues?first=500", $headers)->assertOk();

    $firsts = [];
    Http::assertSent(function ($request) use (&$firsts) {
        $firsts[] = $request->data()['variables']->first ?? null;

        return true;
    });
    expect($firsts)->toContain(50)->toContain(100);
});
