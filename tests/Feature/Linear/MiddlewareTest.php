<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('linear routes require authentication', function () {
    $account = Account::factory()->withLinear()->create();

    $this->getJson("/api/{$account->id}/linear/viewer")
        ->assertUnauthorized();
});

test('linear routes return 404 when account belongs to another user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $account = Account::factory()->withLinear()->for($otherUser)->create();
    $token = $user->createToken('test');

    $this->getJson("/api/{$account->id}/linear/viewer", [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ])
        ->assertNotFound();
});

test('linear routes return 404 when linear_used is false', function () {
    $user = User::factory()->create();
    $account = Account::factory()->for($user)->create([
        'linear_used' => false,
        'linear_api_token' => null,
    ]);
    $token = $user->createToken('test');

    $this->getJson("/api/{$account->id}/linear/viewer", [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ])
        ->assertNotFound();
});

test('linear routes return 404 when linear_used is true but token is null', function () {
    $user = User::factory()->create();
    $account = Account::factory()->for($user)->create([
        'linear_used' => true,
        'linear_api_token' => null,
    ]);
    $token = $user->createToken('test');

    $this->getJson("/api/{$account->id}/linear/viewer", [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ])
        ->assertNotFound();
});

test('linear routes return 200 when account is fully connected', function () {
    Http::fake(['https://api.linear.app/*' => Http::response([
        'data' => ['viewer' => ['id' => 'user-1', 'teams' => ['nodes' => []]]],
    ], 200)]);

    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $token = $user->createToken('test');

    $this->getJson("/api/{$account->id}/linear/viewer", [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ])
        ->assertOk();
});
