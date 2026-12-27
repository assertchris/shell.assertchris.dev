<?php

namespace App\Http\Responders\Api\GitHub;

use App\Exceptions\GitHub\GitHubRateLimitException;
use App\Http\Requests\GitHub\ListRepoIssuesRequest;
use App\Http\Resources\GitHub\GitHubIssueResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListRepoIssuesResponder
{
    public function __invoke(ListRepoIssuesRequest $request, Account $account, string $owner, string $repo): AnonymousResourceCollection|JsonResponse
    {
        $validated = $request->validated();

        $validated['state'] ??= 'open';
        $validated['page'] ??= 1;
        $validated['per_page'] ??= 30;

        try {
            $data = (new GitHubService($account))->repoIssues($owner, $repo, $validated);

            return GitHubIssueResource::collection($data)
                ->additional(['meta' => ['total_count' => count($data)]]);
        } catch (GitHubRateLimitException $e) {
            return response()->json(['error' => 'GitHub rate limit exceeded.'], 429, [
                'Retry-After' => $e->retryAfter,
            ]);
        }
    }
}
