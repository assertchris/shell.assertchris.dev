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

test('attachment list is paginated with defaults and next cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['attachments' => relationConnection([['id' => 'a1', 'title' => 'Doc', 'url' => 'https://example.com', 'creator' => ['id' => 'u1', 'name' => 'Ada']]], true, 'cur-2')]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments", $headers)
        ->assertOk()
        ->assertJsonPath('meta.next_cursor', 'cur-2')
        ->assertJsonPath('meta.has_next_page', true)
        ->assertJsonCount(1, 'data');

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 50 && relationVariables($request)['after'] === null);
});

test('attachment list caps the page size at 100 and forwards the cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['attachments' => relationConnection([])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments?first=500&after=abc", $headers)->assertOk()
        ->assertJsonPath('meta.next_cursor', null);

    Http::assertSent(fn (Request $request) => relationVariables($request)['first'] === 100 && relationVariables($request)['after'] === 'abc');
});

test('attachment list is cached per cursor', function () use ($issue) {
    [$account, $headers] = relationSetup(['IssueRelation' => ['issue' => ['attachments' => relationConnection([['id' => 'a1', 'title' => 'Doc', 'url' => 'https://example.com', 'creator' => ['id' => 'u1', 'name' => 'Ada']]])]]]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments", $headers)->assertOk();
    Http::assertSentCount(1);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments?after=next", $headers)->assertOk();
    Http::assertSentCount(2);
});

test('attachment list rejects an invalid page size', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments?first=0", $headers)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('first');

    Http::assertNothingSent();
});

test('attachment list resolves a human identifier to the issue uuid', function () {
    [$account, $headers] = relationSetup([
        'IssueId' => ['issue' => ['id' => '11111111-1111-1111-1111-111111111111']],
        'IssueRelation' => ['issue' => ['attachments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/ENG-1/attachments", $headers)->assertOk();

    Http::assertSent(fn (Request $request) => (relationVariables($request)['id'] ?? null) === '11111111-1111-1111-1111-111111111111' && isset(relationVariables($request)['first']));
});

test('create attachment links a url', function () use ($issue) {
    [$account, $headers] = relationSetup(['AttachmentLinkURL' => ['attachmentLinkURL' => ['success' => true, 'attachment' => ['id' => 'a1', 'title' => 'Doc', 'url' => 'https://example.com', 'creator' => ['id' => 'u1', 'name' => 'Ada']]]]]);

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", ['url' => 'https://example.com', 'title' => 'Doc'], $headers)
        ->assertCreated()
        ->assertJsonPath('data.url', 'https://example.com')
        ->assertJsonPath('data.creator.name', 'Ada');

    Http::assertSent(fn (Request $request) => (relationVariables($request) ?? null) === ['issueId' => $issue, 'url' => 'https://example.com', 'title' => 'Doc']);
});

test('create attachment requires a valid url', function () use ($issue) {
    [$account, $headers] = relationSetup([]);

    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", [], $headers)->assertJsonValidationErrors('url');
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", ['url' => 'nope'], $headers)->assertJsonValidationErrors('url');
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", ['url' => 'javascript:alert(1)'], $headers)->assertJsonValidationErrors('url');
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", ['url' => 'ftp://example.com/file'], $headers)->assertJsonValidationErrors('url');
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", ['url' => 'file:///etc/passwd'], $headers)->assertJsonValidationErrors('url');
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", ['url' => 'https://example.com/'.str_repeat('a', 2050)], $headers)->assertJsonValidationErrors('url');

    Http::assertNothingSent();
});

test('create attachment flushes the attachment cache', function () use ($issue) {
    [$account, $headers] = relationSetup([
        'AttachmentLinkURL' => ['attachmentLinkURL' => ['success' => true, 'attachment' => ['id' => 'a1', 'title' => 'Doc', 'url' => 'https://example.com', 'creator' => ['id' => 'u1', 'name' => 'Ada']]]],
        'IssueRelation' => ['issue' => ['attachments' => relationConnection([])]],
    ]);

    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments", $headers)->assertOk();
    $this->postJson("/api/{$account->id}/linear/issues/{$issue}/attachments", ['url' => 'https://example.com'], $headers)->assertCreated();
    $this->getJson("/api/{$account->id}/linear/issues/{$issue}/attachments", $headers)->assertOk();

    Http::assertSentCount(3);
});
