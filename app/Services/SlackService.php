<?php

namespace App\Services;

use AC\LaravelTaggedCache\TaggedCache;
use App\Exceptions\Slack\SlackUnavailableException;
use App\Models\Account;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SlackService
{
    /**
     * Returns all channels, DMs, and group DMs visible to the connected account.
     * For DM conversations (im type), `name` is derived as `dm:<user_id>` since
     * Slack does not provide a name field for 1:1 DMs. For group DMs (mpim type),
     * the Slack-provided name is used as-is.
     *
     * @return array<int, array{id: string, name: string, is_private: bool, num_members: int}>
     */
    public function listChannels(Account $account, ?string $cursor = null): array
    {
        return TaggedCache::for(
            tags: ['slack', "slack:{$account->id}"],
            context: ['type' => 'channels', 'cursor' => $cursor],
        )->remember(config('cache.ttl.slack.channels'), function () use ($account, $cursor) {
            $params = [
                'limit' => 200,
                'exclude_archived' => true,
                'types' => 'public_channel,private_channel,im,mpim',
            ];

            if ($cursor !== null) {
                $params['cursor'] = $cursor;
            }

            $response = $this->call($account, 'get', 'conversations.list', $params);

            return array_map(
                function (array $channel) {
                    $name = isset($channel['user'])
                        ? 'dm:'.$channel['user']
                        : ($channel['name'] ?? '');

                    return [
                        'id' => $channel['id'],
                        'name' => $name,
                        'is_private' => $channel['is_private'],
                        'num_members' => $channel['num_members'] ?? 0,
                    ];
                },
                $response->json('channels') ?? []
            );
        });
    }

    /**
     * @return array{messages: array<int, array{ts: string, user: string, text: string}>, next_cursor: string|null}
     */
    public function listMessages(Account $account, string $channelId, int $limit = 50, ?string $cursor = null): array
    {
        return TaggedCache::for(
            tags: ['slack', "slack:{$account->id}", "slack:{$account->id}:channel:{$channelId}"],
            context: ['type' => 'messages', 'channelId' => $channelId, 'limit' => $limit, 'cursor' => $cursor],
        )->remember(config('cache.ttl.slack.messages'), function () use ($account, $channelId, $limit, $cursor) {
            $params = [
                'channel' => $channelId,
                'limit' => $limit,
            ];

            if ($cursor !== null) {
                $params['cursor'] = $cursor;
            }

            $response = $this->call($account, 'get', 'conversations.history', $params);

            $messages = array_map(
                fn (array $message) => [
                    'ts' => $message['ts'],
                    'user' => $message['user'] ?? '',
                    'text' => $message['text'] ?? '',
                ],
                $response->json('messages') ?? []
            );

            return [
                'messages' => $messages,
                'next_cursor' => $response->json('response_metadata.next_cursor') ?: null,
            ];
        });
    }

    /**
     * @return array{users: array<int, array{id: string, name: string, real_name: string, is_bot: bool}>, next_cursor: string|null}
     */
    public function listUsers(Account $account, ?string $cursor = null): array
    {
        return TaggedCache::for(
            tags: ['slack', "slack:{$account->id}"],
            context: ['type' => 'users', 'cursor' => $cursor],
        )->remember(config('cache.ttl.slack.users'), function () use ($account, $cursor) {
            $params = ['limit' => 200];

            if ($cursor !== null) {
                $params['cursor'] = $cursor;
            }

            $response = $this->call($account, 'get', 'users.list', $params);

            $members = array_filter(
                $response->json('members') ?? [],
                fn (array $member) => ! ($member['deleted'] ?? false)
            );

            $users = array_map(
                fn (array $member) => [
                    'id' => $member['id'],
                    'name' => $member['name'],
                    'real_name' => $member['real_name'] ?? '',
                    'is_bot' => $member['is_bot'] ?? false,
                ],
                array_values($members)
            );

            return [
                'users' => $users,
                'next_cursor' => $response->json('response_metadata.next_cursor') ?: null,
            ];
        });
    }

    /**
     * @return array{channel_id: string}
     */
    public function openConversation(Account $account, string $userId): array
    {
        $response = $this->call($account, 'post', 'conversations.open', [
            'users' => $userId,
        ]);

        return [
            'channel_id' => $response->json('channel.id'),
        ];
    }

    /**
     * @return array{ok: bool, ts: string}
     */
    public function sendMessage(Account $account, string $channelId, string $text): array
    {
        $response = $this->call($account, 'post', 'chat.postMessage', [
            'channel' => $channelId,
            'text' => $text,
        ]);

        return [
            'ok' => true,
            'ts' => $response->json('ts'),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     *
     * @throws SlackUnavailableException
     */
    private function call(Account $account, string $method, string $endpoint, array $params): Response
    {
        try {
            $response = Http::withToken($account->slack_access_token)
                ->{$method}("https://slack.com/api/{$endpoint}", $params);
        } catch (ConnectionException $e) {
            Log::warning('Slack request failed.', ['endpoint' => $endpoint, 'exception' => $e::class]);

            throw new SlackUnavailableException('connection_failed', previous: $e);
        }

        if (! $response->json('ok')) {
            $error = (string) $response->json('error');

            Log::warning('Slack API returned an error.', ['endpoint' => $endpoint, 'error' => $error]);

            throw new SlackUnavailableException($error);
        }

        return $response;
    }
}
