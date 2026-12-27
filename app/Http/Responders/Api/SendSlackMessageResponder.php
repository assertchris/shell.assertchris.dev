<?php

namespace App\Http\Responders\Api;

use AC\LaravelTaggedCache\TaggedCache;
use App\Http\Requests\Slack\SendMessageRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SendSlackMessageResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(SendMessageRequest $request, Account $account, string $channelId): JsonResponse
    {
        try {
            $result = $this->slackService->sendMessage($account, $channelId, $request->validated('text'));

            TaggedCache::for(tags: ["slack:{$account->id}:channel:{$channelId}"])->flush();

            return response()->json(['ts' => $result['ts']]);
        } catch (\Throwable $e) {
            if ($e instanceof HttpException) {
                throw $e;
            }

            return response()->json(['error' => 'Slack API unavailable: '.$e->getMessage()], 503);
        }
    }
}
