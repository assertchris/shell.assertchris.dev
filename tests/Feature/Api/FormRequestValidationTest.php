<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function validationFailure(string $method, string $path, array $data, string $state): mixed
{
    $user = User::factory()->create();
    $account = ($state === 'default' ? Account::factory() : Account::factory()->{$state}())->for($user)->create();
    $token = $user->createToken('test');

    return test()->json(strtoupper($method), str_replace('{account}', (string) $account->id, $path), $data, [
        'Authorization' => 'Bearer '.$token->plainTextToken,
    ]);
}

dataset('invalid requests', [
    'github repos per_page' => ['get', '/api/{account}/github/repos?per_page=500', 'per_page', 'withGitHub'],
    'github repos type' => ['get', '/api/{account}/github/repos?type=nope', 'type', 'withGitHub'],
    'github issues filter' => ['get', '/api/{account}/github/issues?filter=nope', 'filter', 'withGitHub'],
    'github issues state' => ['get', '/api/{account}/github/issues?state=nope', 'state', 'withGitHub'],
    'github user issues page' => ['get', '/api/{account}/github/user/issues?page=0', 'page', 'withGitHub'],
    'github repo issues state' => ['get', '/api/{account}/github/repos/o/r/issues?state=nope', 'state', 'withGitHub'],
    'github repo issues labels' => ['get', '/api/{account}/github/repos/o/r/issues?labels[]=x', 'labels', 'withGitHub'],
    'github pulls per_page' => ['get', '/api/{account}/github/repos/o/r/pulls?per_page=0', 'per_page', 'withGitHub'],
    'github notifications all' => ['get', '/api/{account}/github/notifications?all=maybe', 'all', 'withGitHub'],
    'github notifications participating' => ['get', '/api/{account}/github/notifications?participating=maybe', 'participating', 'withGitHub'],
    'github search issues q' => ['get', '/api/{account}/github/search/issues', 'q', 'withGitHub'],
    'github search pulls page' => ['get', '/api/{account}/github/search/pulls?q=x&page=abc', 'page', 'withGitHub'],
    'calendar per_page' => ['get', '/api/{account}/calendar?per_page=0', 'per_page', 'withGoogleCalendar'],
    'calendar page' => ['get', '/api/{account}/calendar?page=0', 'page', 'withGoogleCalendar'],
    'mailbox per_page' => ['get', '/api/{account}/mailbox/INBOX/messages?per_page=0', 'per_page', 'default'],
    'slack messages limit' => ['get', '/api/slack/{account}/channels/C1/messages?limit=0', 'limit', 'withSlack'],
    'slack messages cursor' => ['get', '/api/slack/{account}/channels/C1/messages?cursor[]=x', 'cursor', 'withSlack'],
    'slack users cursor' => ['get', '/api/slack/{account}/users?cursor[]=x', 'cursor', 'withSlack'],
    'slack channels cursor' => ['get', '/api/slack/{account}/channels?cursor[]=x', 'cursor', 'withSlack'],
]);

it('rejects invalid input with 422 and the failing field', function (string $method, string $path, string $field, string $state) {
    validationFailure($method, $path, [], $state)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with('invalid requests');

it('rejects invalid purge cache input with 422 and the failing field', function () {
    validationFailure('post', '/api/{account}/laravel-cloud/environments/env/purge-cache', ['path' => ['x']], 'withLaravelCloud')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('path');
});

it('rejects a calendar entry with a missing end with 422', function () {
    validationFailure('post', '/api/{account}/calendar', ['summary' => 'x'], 'withGoogleCalendar')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['start', 'end']);
});

it('rejects a command that is not a string with 422', function () {
    validationFailure('post', '/api/{account}/laravel-cloud/environments/env/commands', ['command' => ['x']], 'withLaravelCloud')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('command');
});

it('rejects a non string slack message with 422', function () {
    validationFailure('post', '/api/slack/{account}/channels/C1/messages', ['text' => ['x']], 'withSlack')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('text');
});

it('rejects a non string slack user id with 422', function () {
    validationFailure('post', '/api/slack/{account}/conversations/open', ['user_id' => ['x']], 'withSlack')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('user_id');
});
