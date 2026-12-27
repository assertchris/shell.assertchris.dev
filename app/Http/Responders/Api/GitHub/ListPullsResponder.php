<?php

namespace App\Http\Responders\Api\GitHub;

use App\Exceptions\GitHub\GitHubRateLimitException;
use App\Http\Requests\GitHub\ListPullsRequest;
use App\Http\Resources\GitHub\GitHubPullResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListPullsResponder
{
    public function __invoke(ListPullsRequest $request, Account $account, string $owner, string $repo): AnonymousResourceCollection|JsonResponse
    {
        $validated = $request->validated();

        $state = $validated['state'] ?? 'open';
        $page = $validated['page'] ?? 1;
        $perPage = $validated['per_page'] ?? 30;

        try {
            $params = ['state' => $state, 'page' => $page, 'per_page' => $perPage];

            $data = (new GitHubService($account))->pulls($owner, $repo, $params);

            return GitHubPullResource::collection($data)
                ->additional(['meta' => ['total_count' => count($data)]]);
        } catch (GitHubRateLimitException $e) {
            return response()->json(['error' => 'GitHub rate limit exceeded.'], 429, [
                'Retry-After' => $e->retryAfter,
            ]);
        }
    }
}
