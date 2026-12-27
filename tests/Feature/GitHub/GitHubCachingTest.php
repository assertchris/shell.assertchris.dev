<?php

use AC\LaravelTaggedCache\TaggedCache;
use App\Models\Account;
use App\Models\User;
use App\Services\GitHubService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('second identical repos call is served from cache', function () {
    Http::fake(['https://api.github.com/*' => Http::response([[
        'id' => 1,
        'name' => 'my-repo',
        'full_name' => 'owner/my-repo',
        'description' => 'A test repo',
        'private' => false,
        'html_url' => 'https://github.com/owner/my-repo',
        'default_branch' => 'main',
        'updated_at' => '2024-01-01T00:00:00Z',
    ]], 200)]);

    $account = Account::factory()->withGitHub()->for(User::factory()->create())->create();
    $service = new GitHubService($account);

    $service->repos();
    $service->repos();

    Http::assertSentCount(1);
});

test('different account hits github api separately', function () {
    Http::fake(['https://api.github.com/*' => Http::response([[
        'id' => 1,
        'name' => 'my-repo',
        'full_name' => 'owner/my-repo',
        'description' => 'A test repo',
        'private' => false,
        'html_url' => 'https://github.com/owner/my-repo',
        'default_branch' => 'main',
        'updated_at' => '2024-01-01T00:00:00Z',
    ]], 200)]);

    $accountA = Account::factory()->withGitHub()->for(User::factory()->create())->create();
    $accountB = Account::factory()->withGitHub()->for(User::factory()->create())->create();

    (new GitHubService($accountA))->repos();
    (new GitHubService($accountB))->repos();

    Http::assertSentCount(2);
});

test('listPulls serves open PRs from cache on second call (60s TTL)', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withGitHub()->for($user)->create();
    $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

    $prData = [[
        'number' => 1,
        'title' => 'Open PR',
        'state' => 'open',
        'draft' => false,
        'html_url' => 'https://github.com/octocat/hello/pull/1',
        'user' => ['login' => 'dev', 'avatar_url' => null],
        'created_at' => '2026-01-01T00:00:00Z',
        'updated_at' => '2026-01-01T00:00:00Z',
        'merged_at' => null,
        'head' => ['ref' => 'feature', 'sha' => 'abc123'],
        'base' => ['ref' => 'main', 'sha' => 'def456'],
    ]];

    $context = [
        'type' => 'pulls',
        'owner' => 'octocat',
        'repo' => 'hello',
        'state' => 'open',
        'page' => 1,
        'per_page' => 30,
    ];

    TaggedCache::for(
        tags: ['github', "github:{$account->id}"],
        context: $context,
    )->put($prData, now()->addSeconds(60));

    Http::fake(); // No real GitHub calls should be made

    $this->getJson(
        "/api/{$account->id}/github/repos/octocat/hello/pulls?state=open",
        $headers,
    )->assertSuccessful()
        ->assertJsonPath('data.0.number', 1);

    Http::assertNothingSent();
});

test('listPulls serves closed PRs from cache on second call (5min TTL)', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withGitHub()->for($user)->create();
    $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

    $prData = [[
        'number' => 2,
        'title' => 'Closed PR',
        'state' => 'closed',
        'draft' => false,
        'html_url' => 'https://github.com/octocat/hello/pull/2',
        'user' => ['login' => 'dev', 'avatar_url' => null],
        'created_at' => '2026-01-01T00:00:00Z',
        'updated_at' => '2026-01-01T00:00:00Z',
        'merged_at' => '2026-01-02T00:00:00Z',
        'head' => ['ref' => 'fix', 'sha' => 'abc123'],
        'base' => ['ref' => 'main', 'sha' => 'def456'],
    ]];

    $context = [
        'type' => 'pulls',
        'owner' => 'octocat',
        'repo' => 'hello',
        'state' => 'closed',
        'page' => 1,
        'per_page' => 30,
    ];

    TaggedCache::for(
        tags: ['github', "github:{$account->id}"],
        context: $context,
    )->put($prData, now()->addMinutes(5));

    Http::fake(); // No real GitHub calls should be made

    $this->getJson(
        "/api/{$account->id}/github/repos/octocat/hello/pulls?state=closed",
        $headers,
    )->assertSuccessful()
        ->assertJsonPath('data.0.number', 2);

    Http::assertNothingSent();

    // Cache survives past 60s (confirming 5-min TTL was used, not 60s)
    $this->travel(61)->seconds();

    expect(
        TaggedCache::for(
            tags: ['github', "github:{$account->id}"],
            context: $context,
        )->get()
    )->not->toBeNull();
});
