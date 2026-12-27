<?php

namespace App\Http\Responders\Api;

use App\Http\Requests\Slack\ListUsersRequest;
use App\Models\Account;
use App\Services\SlackService;
use Illuminate\Http\JsonResponse;

class ListSlackUsersResponder
{
    public function __construct(public SlackService $slackService) {}

    public function __invoke(ListUsersRequest $request, Account $account): JsonResponse
    {
        $cursor = $request->validated('cursor');

        $result = $this->slackService->listUsers($account, $cursor ?: null);

        return response()->json(['data' => $result['users'], 'meta' => ['next_cursor' => $result['next_cursor']]]);
    }
}
