<?php

namespace App\Http\Responders\Api\GitHub;

use App\Exceptions\GitHub\GitHubRateLimitException;
use App\Http\Requests\GitHub\SearchIssuesRequest;
use App\Http\Resources\GitHub\GitHubPullResource;
use App\Http\Resources\GitHub\GitHubSearchResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchIssuesResponder
{
    public function __invoke(SearchIssuesRequest $request, Account $account): AnonymousResourceCollection|JsonResponse
    {
        $validated = $request->validated();

        try {
            $params = array_filter([
                'page' => $validated['page'] ?? null,
                'per_page' => $validated['per_page'] ?? null,
            ]);

            $data = (new GitHubService($account))->searchIssues($validated['q'], $params);

            return (new GitHubSearchResource($data, GitHubPullResource::collection($data['items'] ?? [])))->respond();
        } catch (GitHubRateLimitException $e) {
            return response()->json(['error' => 'GitHub rate limit exceeded.'], 429, [
                'Retry-After' => $e->retryAfter,
            ]);
        }
    }
}
