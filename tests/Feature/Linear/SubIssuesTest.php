<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

if (! function_exists('relationSetup')) {
    /**
     * @param  array<string, array<string, mixed>>  $responses  keyed by a substring of the GraphQL operation
     * @return array{0: Account, 1: array<string, string>}
     */
    function relationSetup(array $responses): array
    {
        Http::fake(['https://api.linear.app/*' => function (Request $request) use ($responses) {
            $query = $request['query'];

            foreach ($responses as $needle => $data) {
                if (str_contains($query, $needle)) {
                    return Http::response(['data' => $data], 200);
                }
            }

            return Http::response(['data' => []], 200);
        }]);

        $user = User::factory()->create();
        $account = Account::factory()->withLinear()->for($user)->create();
        $token = $user->createToken('test');

        return [$account, ['Authorization' => 'Bearer '.$token->plainTextToken]];
    }
}

if (! function_exists('relationVariables')) {
    /** @return array<string, mixed> */
    function relationVariables(Request $request): array
    {
        return json_decode(json_encode($request['variables']), true);
    }
}

if (! function_exists('relationConnection')) {
    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    function relationConnection(array $nodes, bool $hasNext = false, ?string $cursor = null): array
    {
        return ['nodes' => $nodes, 'pageInfo' => ['hasNextPage' => $hasNext, 'endCursor' => $cursor]];
    }
}

$issue = '11111111-1111-1111-1111-111111111111';

test('children list is paginated with defaults and next cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['children' => relationConnection([['id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'Child', 'priority' => 2, 'state' => ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted'], 'assignee' => null, 'parent' => ['id' => '11111111-1111-1111-1111-111111111111']]], true, 'cur-2')]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children", $headers)
        ->assertOk()
        ->assertJsonPath('meta.next_cursor', 'cur-2')
        ->assertJsonPath('meta.has_next_page', true)
        ->assertJsonCount(1, 'data');

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 50 && relationVariables($request)['after'] === null);
});

test('children list caps the page size at 100 and forwards the cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['children' => relationConnection([])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children?first=500&after=abc", $headers)->assertOk()
        ->assertJsonPath('meta.next_cursor', null);

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 100 && relationVariables($request)['after'] === 'abc');
});

test('children list is cached per cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['children' => relationConnection([['id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'Child', 'priority' => 2, 'state' => ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted'], 'assignee' => null, 'parent' => ['id' => '11111111-1111-1111-1111-111111111111']]])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children?after=next", $headers)->assertOk();
    Http::assertSentCount(2);
});

test('children list rejects an invalid page size', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children?first=0", $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('first');

    Http::assertNothingSent();
});

test('children list resolves a human identifier to the issue uuid', function () {
    [$account, $headers] = relationSetup([
        'IssueId' => ['issue' => ['id' => '11111111-1111-1111-1111-111111111111']],
        'IssueRelation' => ['issue' => ['children' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1/children", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => (relationVariables($request)['id'] ?? null) === '11111111-1111-1111-1111-111111111111' && isset(relationVariables($request)['first']));
});

test('children list shapes the resource', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['children' => relationConnection([['id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'Child', 'priority' => 2, 'state' => ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted'], 'assignee' => null, 'parent' => ['id' => '11111111-1111-1111-1111-111111111111']]])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children", $headers)
        ->assertJsonPath('data.0.identifier', 'ENG-2')
        ->assertJsonPath('data.0.state.name', 'Todo')
        ->assertJsonPath('data.0.parent_id', $issue);
});

test('create sub-issue defaults the team to the parent team', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'IssueTeam' => ['issue' => ['team' => ['id' => 'team-9']]],
        'IssueCreate' => ['issueCreate' => ['success' => true, 'issue' => ['id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'Child', 'priority' => 2, 'state' => ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted'], 'assignee' => null, 'parent' => ['id' => '11111111-1111-1111-1111-111111111111']]]],
    ]);

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/children", ['title' => 'Child', 'priority' => 2, 'description' => 'd', 'assignee_id' => 'u1'], $headers)
        ->assertCreated()
        ->assertJsonPath('data.identifier', 'ENG-2');

    Http::assertSent(fn (Request $request) => (relationVariables($request)['input'] ?? null) === [
        'teamId' => 'team-9', 'parentId' => $issue, 'title' => 'Child', 'description' => 'd', 'assigneeId' => 'u1', 'priority' => 2,
    ]);
});

test('create sub-issue validates its input', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/children", ['priority' => 9], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'priority']);

    Http::assertNothingSent();
});

test('create sub-issue flushes the children cache', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'IssueTeam' => ['issue' => ['team' => ['id' => 'team-9']]],
        'IssueCreate' => ['issueCreate' => ['success' => true, 'issue' => ['id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'Child', 'priority' => 2, 'state' => ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted'], 'assignee' => null, 'parent' => ['id' => '11111111-1111-1111-1111-111111111111']]]],
        'IssueRelation' => ['issue' => ['children' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children", $headers)->assertOk();
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/children", ['title' => 'Child'], $headers)->assertCreated();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/children", $headers)->assertOk();

    Http::assertSentCount(4);
});

test('set parent updates the issue and resolves the parent identifier', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'IssueId' => ['issue' => ['id' => '22222222-2222-2222-2222-222222222222']],
        'IssueParent' => ['issue' => ['parent' => null]],
        'IssueSetParent' => ['issueUpdate' => ['success' => true, 'issue' => ['id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'Child', 'priority' => 2, 'state' => ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted'], 'assignee' => null, 'parent' => ['id' => '11111111-1111-1111-1111-111111111111']]]],
    ]);

    $this->putJson("/api/{$account->id}/linear/issues/{$issue}/parent", ['parent_id' => 'ENG-9'], $headers)
        ->assertOk()
        ->assertJsonPath('data.id', 'i2');

    Http::assertSent(fn (Request $request) => (relationVariables($request)['input'] ?? null) === ['parentId' => '22222222-2222-2222-2222-222222222222']);
});

test('set parent requires a parent id', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->putJson("/api/{$account->id}/linear/issues/{$issue}/parent", [], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('parent_id');
});

test('clear parent sends a null parent and flushes the old parent', function () use ($issue) {
    $oldParent = '33333333-3333-3333-3333-333333333333';
    [$account, $headers] = relationSetup([
        'IssueParent' => ['issue' => ['parent' => ['id' => $oldParent]]],
        'IssueSetParent' => ['issueUpdate' => ['success' => true, 'issue' => ['id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'Child', 'priority' => 2, 'state' => ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted'], 'assignee' => null, 'parent' => ['id' => '11111111-1111-1111-1111-111111111111']]]],
        'IssueRelation' => ['issue' => ['children' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$oldParent}/children", $headers)->assertOk();

    $this->deleteJson("/api/{$account->id}/linear/issues/{$issue}/parent", [], $headers)->assertOk();

    Http::assertSent(fn (Request $request) => array_key_exists('input', relationVariables($request) ?? []) && relationVariables($request)['input'] === ['parentId' => null]);

    $this->getJson("/api/{$account->id}/linear/issues/{$oldParent}/children", $headers)->assertOk();
    Http::assertSentCount(4);
});
