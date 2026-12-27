<?php

namespace App\Http\Responders\Api;

use App\Http\Requests\Slack\ListMessagesRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ListSlackMessagesResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(ListMessagesRequest $request, Account $account, string $channelId): JsonResponse
    {
        $limit = min(200, (int) $request->validated('limit', 50));
        $cursor = $request->validated('cursor');

        try {
            $result = $this->slackService->listMessages($account, $channelId, $limit, $cursor ?: null);

            return response()->json([
                'data' => $result['messages'],
                'meta' => [
                    'next_cursor' => $result['next_cursor'],
                ],
            ]);
        } catch (\Throwable $e) {
            if ($e instanceof HttpException) {
                throw $e;
            }

            return response()->json(['error' => 'Slack API unavailable: '.$e->getMessage()], 503);
        }
    }
}
