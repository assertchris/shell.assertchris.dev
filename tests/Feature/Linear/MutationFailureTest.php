<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

const LINEAR_FAILURE_ISSUE = '11111111-1111-1111-1111-111111111111';

dataset('linear mutations that return no entity', [
    'create label' => ['post', '/labels', ['name' => 'Bug', 'team_id' => 't1'], 'issueLabelCreate'],
    'create comment' => ['post', '/issues/'.LINEAR_FAILURE_ISSUE.'/comments', ['body' => 'Hi'], 'commentCreate'],
    'update comment' => ['patch', '/comments/c1', ['body' => 'Hi'], 'commentUpdate'],
    'create sub-issue' => ['post', '/issues/'.LINEAR_FAILURE_ISSUE.'/children', ['title' => 'Child'], 'issueCreate'],
    'set parent' => ['put', '/issues/'.LINEAR_FAILURE_ISSUE.'/parent', ['parent_id' => '22222222-2222-2222-2222-222222222222'], 'issueUpdate'],
    'create attachment' => ['post', '/issues/'.LINEAR_FAILURE_ISSUE.'/attachments', ['url' => 'https://example.com'], 'attachmentLinkURL'],
    'update issue' => ['patch', '/issues/'.LINEAR_FAILURE_ISSUE, ['title' => 'x'], 'issueUpdate'],
]);

test('a mutation that reports failure and returns no entity yields 502', function (string $method, string $uri, array $body, string $field, bool $success) {
    Http::fake(['https://api.linear.app/*' => function (Request $request) use ($field, $success) {
        if (str_contains($request['query'], 'IssueTeam')) {
            return Http::response(['data' => ['issue' => ['team' => ['id' => 'team-9']]]], 200);
        }

        if (str_contains($request['query'], $field)) {
            return Http::response(['data' => [$field => ['success' => $success]]], 200);
        }

        return Http::response(['data' => []], 200);
    }]);

    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

    $this->json($method, "/api/{$account->id}/linear{$uri}", $body, $headers)->assertStatus(502);
})->with('linear mutations that return no entity')->with([false, true]);
