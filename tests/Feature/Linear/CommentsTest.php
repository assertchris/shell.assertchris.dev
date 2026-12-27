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

test('comment list is paginated with defaults and next cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['comments' => relationConnection([['id' => 'c1', 'body' => 'Hi', 'parent' => null, 'user' => ['id' => 'u1', 'name' => 'Ada']]], true, 'cur-2')]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)
        ->assertOk()
        ->assertJsonPath('meta.next_cursor', 'cur-2')
        ->assertJsonPath('meta.has_next_page', true)
        ->assertJsonCount(1, 'data');

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 50 && relationVariables($request)['after'] === null);
});

test('comment list caps the page size at 100 and forwards the cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['comments' => relationConnection([])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments?first=500&after=abc", $headers)->assertOk()
        ->assertJsonPath('meta.next_cursor', null);

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 100 && relationVariables($request)['after'] === 'abc');
});

test('comment list is cached per cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['comments' => relationConnection([['id' => 'c1', 'body' => 'Hi', 'parent' => null, 'user' => ['id' => 'u1', 'name' => 'Ada']]])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments?after=next", $headers)->assertOk();
    Http::assertSentCount(2);
});

test('comment list rejects an invalid page size', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments?first=0", $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('first');

    Http::assertNothingSent();
});

test('comment list resolves a human identifier to the issue uuid', function () {
    [$account, $headers] = relationSetup([
        'IssueId' => ['issue' => ['id' => '11111111-1111-1111-1111-111111111111']],
        'IssueRelation' => ['issue' => ['comments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1/comments", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => (relationVariables($request)['id'] ?? null) === '11111111-1111-1111-1111-111111111111' && isset(relationVariables($request)['first']));
});

test('comment list shapes the resource', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['comments' => relationConnection([
        ['id' => 'c1', 'body' => 'Hi', 'parent' => ['id' => 'c0'], 'user' => ['id' => 'u1', 'name' => 'Ada']],
    ])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)
        ->assertJsonPath('data.0.body', 'Hi')
        ->assertJsonPath('data.0.parent_id', 'c0')
        ->assertJsonPath('data.0.user.name', 'Ada');
});

test('create comment posts a comment and supports replies', function () use ($issue) {
    [$account, $headers] = relationSetup(['CommentCreate' => ['commentCreate' => ['success' => true, 'comment' => ['id' => 'c2', 'body' => 'Reply', 'parent' => ['id' => 'c1']]]]]);

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/comments", ['body' => 'Reply', 'parent_id' => 'c1'], $headers)
        ->assertCreated()
        ->assertJsonPath('data.id', 'c2')
        ->assertJsonPath('data.parent_id', 'c1');

    Http::assertSent(fn (Request $request) => relationVariables($request)['input'] === ['issueId' => $issue, 'body' => 'Reply', 'parentId' => 'c1']);
});

test('create comment requires a body', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/comments", [], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    Http::assertNothingSent();
});

test('create comment busts the issue comment cache', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'CommentCreate' => ['commentCreate' => ['success' => true, 'comment' => ['id' => 'c2']]],
        'IssueRelation' => ['issue' => ['comments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/comments", ['body' => 'x'], $headers)->assertCreated();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();

    Http::assertSentCount(3);
});

test('update comment edits the body and flushes the owning issue', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'CommentUpdate' => ['commentUpdate' => ['success' => true, 'comment' => ['id' => 'c1', 'body' => 'Edited', 'issue' => ['id' => $issue]]]],
        'IssueRelation' => ['issue' => ['comments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();

    $this->patchJson("/api/{$account->id}/linear/comments/c1", ['body' => 'Edited'], $headers)
        ->assertOk()
        ->assertJsonPath('data.body', 'Edited');

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();
    Http::assertSentCount(3);
});

test('update comment requires a body', function () {
    [$account, $headers] = relationSetup([]);

    $this->patchJson("/api/{$account->id}/linear/comments/c1", [], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');
});

test('delete comment removes it and flushes the owning issue', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'CommentIssue' => ['comment' => ['issue' => ['id' => $issue]]],
        'CommentDelete' => ['commentDelete' => ['success' => true]],
        'IssueRelation' => ['issue' => ['comments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();
    $this->deleteJson("/api/{$account->id}/linear/comments/c1", [], $headers)->assertNoContent();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();

    Http::assertSentCount(4);
});
