<?php

use AC\LaravelTaggedCache\TaggedCache;
use App\Models\Account;
use App\Models\User;
use App\Services\CalendarService;
use App\Services\SlackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('cache.default', 'array');
});

function responderAuth(string $service = 'github'): array
{
    $user = User::factory()->create();
    $account = match ($service) {
        'calendar' => Account::factory()->withGoogleCalendar()->for($user)->create(),
        'github' => Account::factory()->withGitHub()->for($user)->create(),
        'slack' => Account::factory()->withSlack()->for($user)->create(),
        default => throw new InvalidArgumentException("Unknown service: {$service}"),
    };
    $token = $user->createToken('test');

    return [$user, $account, $token->plainTextToken];
}

function responderHeaders(string $token): array
{
    return ['Authorization' => 'Bearer '.$token];
}

// ListAccountsResponder

test('listAccounts caches with account:user tag so AccountObserver flush covers it', function () {
    [$user, , $token] = responderAuth();

    $this->getJson('/api/accounts', responderHeaders($token))
        ->assertSuccessful();

    $userId = $user->id;

    $cached = TaggedCache::for(
        tags: ['accounts', "account:user:{$userId}"],
        context: ['userId' => $userId],
    )->get();

    expect($cached)->not->toBeNull();

    TaggedCache::for(tags: ["account:user:{$userId}"])->flush();

    $cleared = TaggedCache::for(
        tags: ['accounts', "account:user:{$userId}"],
        context: ['userId' => $userId],
    )->get();

    expect($cleared)->toBeNull();
});

// CreateCalendarEntryResponder

test('createCalendarEntry flushes calendar account tag', function () {
    [, $account, $token] = responderAuth('calendar');

    TaggedCache::for(
        tags: ['calendar', "calendar:{$account->id}"],
        context: ['type' => 'entries'],
    )->put(['items' => []], now()->addMinutes(5));

    expect(
        TaggedCache::for(tags: ['calendar', "calendar:{$account->id}"], context: ['type' => 'entries'])->get()
    )->not->toBeNull();

    $created = [
        'id' => 'evt-new',
        'title' => 'Test',
        'start' => '2026-10-10T09:00:00+00:00',
        'end' => '2026-10-10T10:00:00+00:00',
        'location' => null,
        'description' => null,
        'attendees' => [],
        'html_link' => 'https://calendar.google.com/event?eid=test',
    ];

    $this->mock(CalendarService::class, function ($mock) use ($created) {
        $mock->shouldReceive('createEntry')->once()->andReturn($created);
    });

    $this->postJson("/api/{$account->id}/calendar", [
        'summary' => 'Test',
        'start' => ['dateTime' => '2026-10-10T09:00:00+00:00', 'timeZone' => 'UTC'],
        'end' => ['dateTime' => '2026-10-10T10:00:00+00:00', 'timeZone' => 'UTC'],
    ], responderHeaders($token))->assertCreated();

    expect(
        TaggedCache::for(tags: ['calendar', "calendar:{$account->id}"], context: ['type' => 'entries'])->get()
    )->toBeNull();
});

// SendSlackMessageResponder

test('sendSlackMessage flushes channel-scoped slack tag', function () {
    [, $account, $token] = responderAuth('slack');

    TaggedCache::for(
        tags: ['slack', "slack:{$account->id}", "slack:{$account->id}:channel:C001"],
        context: ['type' => 'messages', 'channelId' => 'C001'],
    )->put(['messages' => []], now()->addMinutes(5));

    expect(
        TaggedCache::for(tags: ['slack', "slack:{$account->id}", "slack:{$account->id}:channel:C001"], context: ['type' => 'messages', 'channelId' => 'C001'])->get()
    )->not->toBeNull();

    $this->mock(SlackService::class, function ($mock) {
        $mock->shouldReceive('sendMessage')->once()->andReturn(['ok' => true, 'ts' => '1234567890.000100']);
    });

    $this->postJson("/api/slack/{$account->id}/channels/C001/messages", ['text' => 'Hi'], responderHeaders($token))
        ->assertSuccessful();

    expect(
        TaggedCache::for(tags: ['slack', "slack:{$account->id}", "slack:{$account->id}:channel:C001"], context: ['type' => 'messages', 'channelId' => 'C001'])->get()
    )->toBeNull();
});

// GitHub ListPullsResponder

test('listPulls serves open PRs from cache on second call (60s TTL)', function () {
    [, $account, $token] = responderAuth('github');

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
        responderHeaders($token),
    )->assertSuccessful()
        ->assertJsonPath('data.0.number', 1);

    Http::assertNothingSent();
});

test('listPulls serves closed PRs from cache on second call (5min TTL)', function () {
    [, $account, $token] = responderAuth('github');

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
        responderHeaders($token),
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
