<?php

namespace App\Http\Responders\Api;

use AC\LaravelTaggedCache\TaggedCache;
use App\Http\Requests\Slack\SendMessageRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;

class SendSlackMessageResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(SendMessageRequest $request, Account $account, string $channelId): JsonResponse
    {
        $result = $this->slackService->sendMessage($account, $channelId, $request->validated('text'));

        TaggedCache::for(tags: ["slack:{$account->id}:channel:{$channelId}"])->flush();

        return response()->json(['ts' => $result['ts']]);
    }
}
