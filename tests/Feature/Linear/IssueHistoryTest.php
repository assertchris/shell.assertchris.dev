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

test('history list is paginated with defaults and next cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['history' => relationConnection([['id' => 'h1', 'createdAt' => '2026-01-01T00:00:00Z', 'actor' => ['id' => 'u1', 'name' => 'Ada'], 'fromState' => ['id' => 's1', 'name' => 'Todo'], 'toState' => ['id' => 's2', 'name' => 'Done'], 'addedLabels' => [['id' => 'l1', 'name' => 'Bug']]]], true, 'cur-2')]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history", $headers)
        ->assertOk()
        ->assertJsonPath('meta.next_cursor', 'cur-2')
        ->assertJsonPath('meta.has_next_page', true)
        ->assertJsonCount(1, 'data');

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 50 && relationVariables($request)['after'] === null);
});

test('history list caps the page size at 100 and forwards the cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['history' => relationConnection([])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history?first=500&after=abc", $headers)->assertOk()
        ->assertJsonPath('meta.next_cursor', null);

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 100 && relationVariables($request)['after'] === 'abc');
});

test('history list is cached per cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['history' => relationConnection([['id' => 'h1', 'createdAt' => '2026-01-01T00:00:00Z', 'actor' => ['id' => 'u1', 'name' => 'Ada'], 'fromState' => ['id' => 's1', 'name' => 'Todo'], 'toState' => ['id' => 's2', 'name' => 'Done'], 'addedLabels' => [['id' => 'l1', 'name' => 'Bug']]]])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history?after=next", $headers)->assertOk();
    Http::assertSentCount(2);
});

test('history list rejects an invalid page size', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history?first=0", $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('first');

    Http::assertNothingSent();
});

test('history list resolves a human identifier to the issue uuid', function () {
    [$account, $headers] = relationSetup([
        'IssueId' => ['issue' => ['id' => '11111111-1111-1111-1111-111111111111']],
        'IssueRelation' => ['issue' => ['history' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1/history", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => (relationVariables($request)['id'] ?? null) === '11111111-1111-1111-1111-111111111111' && isset(relationVariables($request)['first']));
});

test('history list shapes the resource', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['history' => relationConnection([['id' => 'h1', 'createdAt' => '2026-01-01T00:00:00Z', 'actor' => ['id' => 'u1', 'name' => 'Ada'], 'fromState' => ['id' => 's1', 'name' => 'Todo'], 'toState' => ['id' => 's2', 'name' => 'Done'], 'addedLabels' => [['id' => 'l1', 'name' => 'Bug']]]])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history", $headers)
        ->assertJsonPath('data.0.actor.name', 'Ada')
        ->assertJsonPath('data.0.to_state.name', 'Done')
        ->assertJsonPath('data.0.added_labels.0.name', 'Bug')
        ->assertJsonPath('data.0.removed_labels', []);
});

test('history query selects the archived field exposed by IssueHistory', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['history' => relationConnection([])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/history", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => preg_match('/^\s*archived$/m', $request['query']) === 1
        && str_contains($request['query'], 'fromState { id name type }'));
});
