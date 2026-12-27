<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Requests\GitHub\ListNotificationsRequest;
use App\Http\Resources\GitHub\GitHubNotificationResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListNotificationsResponder
{
    public function __invoke(ListNotificationsRequest $request, Account $account): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $validated['all'] ??= false;
        $validated['participating'] ??= false;

        $data = (new GitHubService($account))->notifications($validated);

        return GitHubNotificationResource::collection($data)
            ->additional(['meta' => ['total_count' => count($data)]]);
    }
}
