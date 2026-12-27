<?php

namespace App\Http\Responders\Api;

use App\Http\Requests\Slack\ListChannelsRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ListSlackChannelsResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(ListChannelsRequest $request, Account $account): JsonResponse
    {
        $cursor = $request->validated('cursor');

        try {
            $channels = $this->slackService->listChannels($account, $cursor ?: null);

            return response()->json(['data' => $channels]);
        } catch (\Throwable $e) {
            if ($e instanceof HttpException) {
                throw $e;
            }

            return response()->json(['error' => 'Slack API unavailable: '.$e->getMessage()], 503);
        }
    }
}
