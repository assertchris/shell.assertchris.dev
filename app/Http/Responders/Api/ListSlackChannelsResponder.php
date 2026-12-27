<?php

namespace App\Http\Responders\Api;

use App\Http\Requests\Slack\ListChannelsRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;

class ListSlackChannelsResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(ListChannelsRequest $request, Account $account): JsonResponse
    {
        $cursor = $request->validated('cursor');

        $channels = $this->slackService->listChannels($account, $cursor ?: null);

        return response()->json(['data' => $channels]);
    }
}
