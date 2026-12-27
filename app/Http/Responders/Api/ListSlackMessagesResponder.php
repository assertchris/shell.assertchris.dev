<?php

namespace App\Http\Responders\Api;

use App\Http\Requests\Slack\ListMessagesRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;

class ListSlackMessagesResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(ListMessagesRequest $request, Account $account, string $channelId): JsonResponse
    {
        $limit = min(200, (int) $request->validated('limit', 50));
        $cursor = $request->validated('cursor');

        $result = $this->slackService->listMessages($account, $channelId, $limit, $cursor ?: null);

        return response()->json([
            'data' => $result['messages'],
            'meta' => [
                'next_cursor' => $result['next_cursor'],
            ],
        ]);
    }
}
