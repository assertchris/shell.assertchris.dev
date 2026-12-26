<?php

use App\Models\Account;
use App\Models\User;
use App\Services\LinearClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function linearViewerRequest(mixed $fakeResponse): TestResponse
{
    Http::fake(['https://api.linear.app/*' => $fakeResponse]);

    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $token = $user->createToken('test');

    return test()->getJson("/api/{$account->id}/linear/viewer", [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ]);
}

test('a 200 with a RATELIMITED error maps to 429', function () {
    linearViewerRequest(Http::response([
        'errors' => [['message' => 'Rate limit exceeded', 'extensions' => ['code' => 'RATELIMITED']]],
    ], 200))
        ->assertStatus(429)
        ->assertHeader('Retry-After', '60');
});

test('a 200 with an authentication error maps to 401', function () {
    linearViewerRequest(Http::response([
        'errors' => [['message' => 'Authentication required', 'extensions' => ['code' => 'AUTHENTICATION_ERROR']]],
    ], 200))
        ->assertUnauthorized();
});

test('a 200 with another error maps to 502 with joined messages', function () {
    linearViewerRequest(Http::response([
        'errors' => [
            ['message' => 'First problem', 'extensions' => ['code' => 'INVALID_INPUT']],
            ['message' => 'Second problem'],
        ],
    ], 200))
        ->assertStatus(502)
        ->assertJsonPath('error', 'First problem; Second problem');
});

test('an HTTP 401 maps to 401', function () {
    linearViewerRequest(Http::response('', 401))
        ->assertUnauthorized();
});

test('an HTTP 429 maps to 429 and passes Retry-After through', function () {
    linearViewerRequest(Http::response('', 429, ['Retry-After' => '120']))
        ->assertStatus(429)
        ->assertHeader('Retry-After', '120');
});

test('an HTTP 500 maps to 502', function () {
    linearViewerRequest(Http::response('boom', 500))
        ->assertStatus(502);
});

test('a non-2xx response carrying a RATELIMITED error maps to 429', function () {
    linearViewerRequest(Http::response([
        'errors' => [['message' => 'Rate limit exceeded', 'extensions' => ['code' => 'RATELIMITED']]],
    ], 400))
        ->assertStatus(429);
});

test('a non-2xx response carrying an authentication error maps to 401', function () {
    linearViewerRequest(Http::response([
        'errors' => [['message' => 'Authentication required', 'extensions' => ['code' => 'AUTHENTICATION_ERROR']]],
    ], 400))
        ->assertUnauthorized();
});

test('a non-2xx response without a parseable body returns a generic message and logs the body', function () {
    Log::spy();

    linearViewerRequest(Http::response('<html>secret upstream detail</html>', 500))
        ->assertStatus(502)
        ->assertJsonPath('error', 'Linear returned an unexpected response (HTTP 500).');

    Log::shouldHaveReceived('warning')->once();
});

test('an entity not found error maps to 404', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

    Http::fake(['https://api.linear.app/*' => Http::response([
        'errors' => [['message' => 'Entity not found: Issue - Could not find referenced Issue.', 'extensions' => ['type' => 'invalid input']]],
    ], 200)]);

    $this->getJson("/api/{$account->id}/linear/issues/ENG-404", $headers)->assertNotFound();
});

test('the upstream request has a timeout and the logged body is truncated', function () {
    expect(LinearClient::TIMEOUT_SECONDS)->toBe(15);

    Log::spy();

    linearViewerRequest(Http::response(str_repeat('x', 5000), 500))->assertStatus(502);

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context) => strlen($context['body']) === 1000);
});
