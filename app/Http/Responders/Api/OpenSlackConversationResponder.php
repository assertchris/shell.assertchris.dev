<?php

namespace App\Http\Responders\Api;

use App\Http\Requests\Slack\OpenConversationRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OpenSlackConversationResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(OpenConversationRequest $request, Account $account): JsonResponse
    {
        try {
            $result = $this->slackService->openConversation($account, $request->validated('user_id'));

            return response()->json(['channel_id' => $result['channel_id']]);
        } catch (\Throwable $e) {
            if ($e instanceof HttpException) {
                throw $e;
            }

            return response()->json(['error' => 'Slack API unavailable: '.$e->getMessage()], 503);
        }
    }
}
