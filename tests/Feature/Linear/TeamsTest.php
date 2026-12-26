<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/** @return array<string, mixed> */
function linearTeamsVars(Request $request): array
{
    return json_decode(json_encode($request['variables'] ?? []), true);
}

/** @return array{0: Account, 1: array<string, string>} */
function linearTeamsSetup(): array
{
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();

    return [$account, ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken]];
}

function linearTeamsViewerFake(): array
{
    return ['data' => ['viewer' => ['id' => 'user-1', 'teams' => ['nodes' => [
        ['id' => 'team-1', 'key' => 'ENG', 'name' => 'Engineering'],
        ['id' => 'team-2', 'key' => 'OPS', 'name' => 'Operations'],
    ]]]]];
}

test('list teams returns the viewer member teams', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearTeamsViewerFake(), 200)]);
    [$account, $headers] = linearTeamsSetup();

    $this->getJson("/api/{$account->id}/linear/teams", $headers)
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => 'team-1', 'key' => 'ENG', 'name' => 'Engineering'],
            ['id' => 'team-2', 'key' => 'OPS', 'name' => 'Operations'],
        ]]);
});

test('list teams filters by name or key', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearTeamsViewerFake(), 200)]);
    [$account, $headers] = linearTeamsSetup();

    $this->getJson("/api/{$account->id}/linear/teams?q=oper", $headers)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.key', 'OPS');
    $this->getJson("/api/{$account->id}/linear/teams?q=eng", $headers)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.key', 'ENG');
    Http::assertSentCount(1);
});

test('list teams validates the query', function () {
    Http::fake();
    [$account, $headers] = linearTeamsSetup();

    $this->getJson("/api/{$account->id}/linear/teams?q=".str_repeat('a', 300), $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});

test('list team states returns workflow states and is cached', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['team' => ['states' => ['nodes' => [
        ['id' => 'state-1', 'name' => 'Todo', 'type' => 'unstarted', 'position' => 1, 'color' => '#fff'],
    ]]]]], 200)]);
    [$account, $headers] = linearTeamsSetup();
    $teamId = '11111111-1111-1111-1111-111111111111';

    $this->getJson("/api/{$account->id}/linear/teams/{$teamId}/states", $headers)
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => 'state-1', 'name' => 'Todo', 'type' => 'unstarted', 'position' => 1, 'color' => '#fff'],
        ]]);
    $this->getJson("/api/{$account->id}/linear/teams/{$teamId}/states", $headers)->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => linearTeamsVars($request)['id'] === $teamId);
});

test('list team states resolves a team key through the viewer teams', function () {
    Http::fake(['https://api.linear.app/*' => Http::sequence()
        ->push(linearTeamsViewerFake(), 200)
        ->push(['data' => ['team' => ['states' => ['nodes' => []]]]], 200),
    ]);
    [$account, $headers] = linearTeamsSetup();

    $this->getJson("/api/{$account->id}/linear/teams/eng/states", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => (linearTeamsVars($request)['id'] ?? null) === 'team-1');
});

test('list team states 404s for an unknown team key', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearTeamsViewerFake(), 200)]);
    [$account, $headers] = linearTeamsSetup();

    $this->getJson("/api/{$account->id}/linear/teams/nope/states", $headers)->assertNotFound();
});
