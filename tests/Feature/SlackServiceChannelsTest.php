<?php

use App\Models\Account;
use App\Models\User;
use App\Services\SlackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('listChannels returns shaped array from mocked response', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withSlack()->create(['user_id' => $user->id]);

    Http::fake([
        'slack.com/api/conversations.list*' => Http::response([
            'ok' => true,
            'channels' => [
                [
                    'id' => 'C001',
                    'name' => 'general',
                    'is_private' => false,
                    'num_members' => 10,
                ],
                [
                    'id' => 'C002',
                    'name' => 'secret',
                    'is_private' => true,
                    'num_members' => 3,
                ],
            ],
        ]),
    ]);

    $channels = app(SlackService::class)->listChannels($account);

    expect($channels)->toHaveCount(2)
        ->and($channels[0])->toBe([
            'id' => 'C001',
            'name' => 'general',
            'is_private' => false,
            'num_members' => 10,
        ])
        ->and($channels[1])->toBe([
            'id' => 'C002',
            'name' => 'secret',
            'is_private' => true,
            'num_members' => 3,
        ]);
});

test('listChannels passes cursor when provided', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withSlack()->create(['user_id' => $user->id]);

    Http::fake([
        'slack.com/api/conversations.list*' => Http::response([
            'ok' => true,
            'channels' => [],
        ]),
    ]);

    app(SlackService::class)->listChannels($account, 'next-cursor-value');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'conversations.list')
            && $request['cursor'] === 'next-cursor-value';
    });
});

test('listChannels normalises DM name to dm:<user_id>', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withSlack()->create(['user_id' => $user->id]);

    Http::fake([
        'slack.com/api/conversations.list*' => Http::response([
            'ok' => true,
            'channels' => [
                [
                    'id' => 'D001',
                    'user' => 'U999',
                    'is_private' => true,
                    'num_members' => 2,
                ],
            ],
        ]),
    ]);

    $channels = app(SlackService::class)->listChannels($account);

    expect($channels)->toHaveCount(1)
        ->and($channels[0])->toBe([
            'id' => 'D001',
            'name' => 'dm:U999',
            'is_private' => true,
            'num_members' => 2,
        ]);
});

test('listChannels passes through mpim name as-is', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withSlack()->create(['user_id' => $user->id]);

    Http::fake([
        'slack.com/api/conversations.list*' => Http::response([
            'ok' => true,
            'channels' => [
                [
                    'id' => 'G001',
                    'name' => 'mpdm-alice--bob--charlie-1',
                    'is_private' => true,
                    'num_members' => 3,
                ],
            ],
        ]),
    ]);

    $channels = app(SlackService::class)->listChannels($account);

    expect($channels)->toHaveCount(1)
        ->and($channels[0])->toBe([
            'id' => 'G001',
            'name' => 'mpdm-alice--bob--charlie-1',
            'is_private' => true,
            'num_members' => 3,
        ]);
});

test('listChannels throws on non-ok response', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withSlack()->create(['user_id' => $user->id]);

    Http::fake([
        'slack.com/api/conversations.list*' => Http::response([
            'ok' => false,
            'error' => 'not_authed',
        ]),
    ]);

    expect(fn () => app(SlackService::class)->listChannels($account))
        ->toThrow(RuntimeException::class, 'not_authed');
});
