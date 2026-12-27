<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('get viewer returns profile and member teams', function () {
    Http::fake(['https://api.linear.app/*' => Http::response([
        'data' => ['viewer' => [
            'id' => 'user-1',
            'name' => 'Ada Lovelace',
            'displayName' => 'ada',
            'email' => 'ada@example.com',
            'admin' => true,
            'teams' => ['nodes' => [
                ['id' => 'team-1', 'key' => 'ENG', 'name' => 'Engineering', 'private' => false],
            ]],
        ]],
    ], 200)]);

    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $token = $user->createToken('test');

    $this->getJson("/api/{$account->id}/linear/viewer", [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ])
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => 'user-1',
            'name' => 'Ada Lovelace',
            'display_name' => 'ada',
            'email' => 'ada@example.com',
            'teams' => [['id' => 'team-1', 'key' => 'ENG', 'name' => 'Engineering']],
        ]]);
});

test('get viewer sends the raw token without a bearer prefix', function () {
    Http::fake(['https://api.linear.app/*' => Http::response([
        'data' => ['viewer' => ['id' => 'user-1', 'teams' => ['nodes' => []]]],
    ], 200)]);

    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $token = $user->createToken('test');

    $this->getJson("/api/{$account->id}/linear/viewer", [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ])->assertOk();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.linear.app/graphql'
        && $request->method() === 'POST'
        && $request->header('Authorization') === ['fake-linear-token']);
});

test('get viewer is cached', function () {
    Http::fake(['https://api.linear.app/*' => Http::response([
        'data' => ['viewer' => ['id' => 'user-1', 'teams' => ['nodes' => []]]],
    ], 200)]);

    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $token = $user->createToken('test');
    $headers = ['Authorization' => 'Bearer '.$token->plainTextToken];

    $this->getJson("/api/{$account->id}/linear/viewer", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/viewer", $headers)->assertOk();

    Http::assertSentCount(1);
});
