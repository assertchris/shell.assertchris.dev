<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/** @return array<string, mixed> */
function linearUsersVars(Request $request): array
{
    return json_decode(json_encode($request['variables'] ?? []), true);
}

/** @return array{0: Account, 1: array<string, string>} */
function linearUsersSetup(): array
{
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();

    return [$account, ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken]];
}

function linearUsersFake(bool $hasNext = false): array
{
    return ['data' => ['users' => [
        'nodes' => [['id' => 'u-1', 'name' => 'Ada Lovelace', 'displayName' => 'ada', 'email' => 'ada@example.com', 'active' => true, 'admin' => true]],
        'pageInfo' => ['hasNextPage' => $hasNext, 'endCursor' => 'cursor-1'],
    ]]];
}

test('list users returns trimmed users with paging meta', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearUsersFake(true), 200)]);
    [$account, $headers] = linearUsersSetup();

    $this->getJson("/api/{$account->id}/linear/users", $headers)
        ->assertOk()
        ->assertExactJson([
            'data' => [['id' => 'u-1', 'name' => 'Ada Lovelace', 'display_name' => 'ada', 'email' => 'ada@example.com', 'active' => true]],
            'meta' => ['next_cursor' => 'cursor-1', 'has_next_page' => true],
        ]);
});

test('list users has a null next cursor on the last page', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearUsersFake(false), 200)]);
    [$account, $headers] = linearUsersSetup();

    $this->getJson("/api/{$account->id}/linear/users", $headers)
        ->assertOk()
        ->assertJsonPath('meta.next_cursor', null)
        ->assertJsonPath('meta.has_next_page', false);
});

test('list users defaults to 50 and caps at 100', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearUsersFake(), 200)]);
    [$account, $headers] = linearUsersSetup();

    $this->getJson("/api/{$account->id}/linear/users", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/users?first=500&after=abc", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => linearUsersVars($request)['first'] === 50 && linearUsersVars($request)['after'] === null);
    Http::assertSent(fn (Request $request) => linearUsersVars($request)['first'] === 100 && linearUsersVars($request)['after'] === 'abc');
});

test('list users builds a search filter', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearUsersFake(), 200)]);
    [$account, $headers] = linearUsersSetup();

    $this->getJson("/api/{$account->id}/linear/users?q=ada", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => linearUsersVars($request)['filter']['or'][0]['name']['containsIgnoreCase'] === 'ada');
});

test('list users is cached per filter and cursor', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(linearUsersFake(), 200)]);
    [$account, $headers] = linearUsersSetup();

    $this->getJson("/api/{$account->id}/linear/users?q=ada", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/users?q=ada", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/users?q=bob", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/users?q=ada&after=x", $headers)->assertOk();
    Http::assertSentCount(3);
});

test('list users validates input', function () {
    Http::fake();
    [$account, $headers] = linearUsersSetup();

    $this->getJson("/api/{$account->id}/linear/users?first=0", $headers)->assertUnprocessable()->assertJsonValidationErrors('first');
    Http::assertNothingSent();
});
