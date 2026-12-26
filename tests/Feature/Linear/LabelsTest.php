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

test('list labels returns team and workspace labels and is paginated', function () {
    [$account, $headers] = relationSetup(['Labels' => ['issueLabels' => relationConnection([['id' => 'l1', 'name' => 'Bug', 'color' => '#f00', 'team' => ['id' => 't1', 'key' => 'ENG', 'name' => 'Engineering']]], true, 'cur-2')]]);

    $this->getJson("/api/{$account->id}/linear/labels?team_id=t1", $headers)
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Bug')
        ->assertJsonPath('data.0.team.key', 'ENG')
        ->assertJsonPath('meta.next_cursor', 'cur-2');

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 50
        && relationVariables($request)['filter']['or'][0] === ['team' => ['id' => ['eq' => 't1']]]
        && relationVariables($request)['filter']['or'][1] === ['team' => ['null' => true]]);
});

test('list labels without a team has no filter and caps the page size', function () {
    [$account, $headers] = relationSetup(['Labels' => ['issueLabels' => relationConnection([])]]);

    $this->getJson("/api/{$account->id}/linear/labels?first=900", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 100 && ! isset(relationVariables($request)['filter']));
});

test('list labels is cached per team and cursor', function () {
    [$account, $headers] = relationSetup(['Labels' => ['issueLabels' => relationConnection([])]]);

    $this->getJson("/api/{$account->id}/linear/labels?team_id=t1", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/labels?team_id=t1", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/labels?team_id=t2", $headers)->assertOk();
    Http::assertSentCount(2);
});

test('create label requires a name and a team', function () {
    [$account, $headers] = relationSetup([]);

    $this->postJson("/api/{$account->id}/linear/labels", [], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'team_id']);

    $this->postJson("/api/{$account->id}/linear/labels", ['name' => 'x', 'team_id' => 't1', 'color' => 'red'], $headers)
        ->assertJsonValidationErrors('color');

    Http::assertNothingSent();
});

test('create label creates it and flushes the static label cache', function () {
    [$account, $headers] = relationSetup([
        'IssueLabelCreate' => ['issueLabelCreate' => ['success' => true, 'issueLabel' => ['id' => 'l1', 'name' => 'Bug', 'color' => '#f00', 'team' => ['id' => 't1', 'key' => 'ENG', 'name' => 'Engineering']]]],
        'Labels' => ['issueLabels' => relationConnection([])],
    ]);

    $this->getJson("/api/{$account->id}/linear/labels", $headers)->assertOk();

    $this->postJson("/api/{$account->id}/linear/labels", ['name' => 'Bug', 'team_id' => 't1', 'color' => '#ff0000'], $headers)
        ->assertCreated()
        ->assertJsonPath('data.id', 'l1');

    Http::assertSent(fn (Request $request) => (relationVariables($request)['input'] ?? null) === ['name' => 'Bug', 'teamId' => 't1', 'color' => '#ff0000']);

    $this->getJson("/api/{$account->id}/linear/labels", $headers)->assertOk();
    Http::assertSentCount(3);
});

test('add label to an issue and flush the issue cache', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'IssueAddLabel' => ['issueAddLabel' => ['success' => true, 'issue' => ['labels' => ['nodes' => [['id' => 'l1', 'name' => 'Bug', 'color' => '#f00', 'team' => ['id' => 't1', 'key' => 'ENG', 'name' => 'Engineering']]]]]]],
        'IssueRelation' => ['issue' => ['comments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/labels", ['label_id' => 'l1'], $headers)
        ->assertOk()
        ->assertJsonPath('data.0.id', 'l1');

    Http::assertSent(fn (Request $request) => (relationVariables($request)['labelId'] ?? null) === 'l1');

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();
    Http::assertSentCount(3);
});

test('add label requires a label id', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/labels", [], $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('label_id');
});

test('remove label from an issue', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRemoveLabel' => ['issueRemoveLabel' => ['success' => true, 'issue' => ['labels' => ['nodes' => []]]]]]);

    $this->deleteJson("/api/{$account->id}/linear/issues/{$issue}/labels/l1", [], $headers)
        ->assertOk()
        ->assertJsonCount(0, 'data');

    Http::assertSent(fn (Request $request) => (relationVariables($request)['id'] ?? null) === $issue && (relationVariables($request)['labelId'] ?? null) === 'l1');
});

test('list labels sends the label fields and no placeholder', function () {
    [$account, $headers] = relationSetup(['Labels' => ['issueLabels' => relationConnection([])]]);

    $this->getJson("/api/{$account->id}/linear/labels", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'color')
        && str_contains($request['query'], 'team { id key name }')
        && ! str_contains($request['query'], 'PLACEHOLDER')
        && ! str_contains($request['query'], '__FIELDS__'));
});

test('remove label flushes the issue cache', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'IssueRemoveLabel' => ['issueRemoveLabel' => ['success' => true, 'issue' => ['labels' => ['nodes' => []]]]],
        'IssueRelation' => ['issue' => ['comments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();
    $this->deleteJson("/api/{$account->id}/linear/issues/{$issue}/labels/l1", [], $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/comments", $headers)->assertOk();

    Http::assertSentCount(3);
});

test('remove label for a missing entity maps to 404', function () use ($issue) {
    Http::fake(['https://api.linear.app/*' => Http::response(['errors' => [['message' => 'Entity not found: IssueLabel']]], 200)]);
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

    $this->deleteJson("/api/{$account->id}/linear/issues/{$issue}/labels/nope", [], $headers)->assertNotFound();
});
