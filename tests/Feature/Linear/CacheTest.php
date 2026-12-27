<?php

use AC\LaravelTaggedCache\TaggedCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('cache.default', 'array');
});

function linearIssuePayload(string $id = '3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10'): array
{
    return ['data' => ['issue' => [
        'id' => $id,
        'identifier' => 'ENG-1',
        'title' => 'Fix it',
        'team' => ['id' => 'team-1', 'key' => 'ENG', 'name' => 'Engineering'],
        'state' => ['id' => 's-1', 'name' => 'Todo', 'type' => 'unstarted'],
    ]]];
}

test('linear issue data expires after 60 seconds', function () {
    [$account, $headers] = linearIssuesSetup();
    $uuid = '3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10';
    fakeLinear(Http::response(linearIssuePayload(), 200));

    $this->getJson("/api/{$account->id}/linear/issues/{$uuid}", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues/{$uuid}", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->travel(61)->seconds();

    $this->getJson("/api/{$account->id}/linear/issues/{$uuid}", $headers)->assertOk();
    Http::assertSentCount(2);
});

test('linear static lookups survive 15 minutes minus a second and expire after', function () {
    [$account, $headers] = linearIssuesSetup();
    fakeLinear(Http::response([
        'data' => ['viewer' => ['id' => 'u-1', 'teams' => ['nodes' => [['id' => 't-1', 'key' => 'ENG', 'name' => 'Engineering']]]]],
    ], 200));

    $this->getJson("/api/{$account->id}/linear/teams", $headers)->assertOk();

    $this->travel(899)->seconds();
    $this->getJson("/api/{$account->id}/linear/teams", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->travel(2)->seconds();
    $this->getJson("/api/{$account->id}/linear/teams", $headers)->assertOk();
    Http::assertSentCount(2);
});

test('linear issue writes flush that issue but leave other accounts and static data alone', function () {
    [$account, $headers] = linearIssuesSetup();
    $uuid = '3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10';
    $unrelated = TaggedCache::for(tags: ['linear', "linear:{$account->id}:static"], context: ['type' => 'unrelated']);
    $unrelated->put('keep', 60);
    $otherAccount = TaggedCache::for(tags: ['linear', 'linear:999:issues'], context: ['type' => 'other']);
    $otherAccount->put('keep', 60);

    fakeLinear(Http::sequence()
        ->push(linearIssuePayload(), 200)
        ->push(['data' => ['issueArchive' => ['success' => true, 'entity' => linearIssuePayload()['data']['issue']]]], 200)
        ->push(linearIssuePayload(), 200),
    );

    $this->getJson("/api/{$account->id}/linear/issues/{$uuid}", $headers)->assertOk();
    $this->postJson("/api/{$account->id}/linear/issues/{$uuid}/archive", [], $headers)->assertSuccessful();
    $this->getJson("/api/{$account->id}/linear/issues/{$uuid}", $headers)->assertOk();

    Http::assertSentCount(3);
    expect($unrelated->get())->toBe('keep')
        ->and($otherAccount->get())->toBe('keep');
});

test('linear label creation flushes static data but not issue data', function () {
    [$account, $headers] = linearIssuesSetup();
    $uuid = '3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10';
    $static = TaggedCache::for(tags: ['linear', "linear:{$account->id}", "linear:{$account->id}:static"], context: ['type' => 'x']);
    $static->put('stale', 900);
    $issue = TaggedCache::for(tags: ['linear', "linear:{$account->id}", "linear:{$account->id}:issue:{$uuid}"], context: ['type' => 'y']);
    $issue->put('fresh', 60);

    fakeLinear(Http::response(['data' => ['issueLabelCreate' => [
        'success' => true,
        'issueLabel' => ['id' => 'l-1', 'name' => 'Bug', 'color' => '#f00', 'team' => ['id' => 't-1', 'key' => 'ENG', 'name' => 'Engineering']],
    ]]], 200));

    $this->postJson("/api/{$account->id}/linear/labels", ['name' => 'Bug', 'team_id' => 't-1'], $headers)->assertSuccessful();

    expect($static->get())->toBeNull()
        ->and($issue->get())->toBe('fresh');
});
