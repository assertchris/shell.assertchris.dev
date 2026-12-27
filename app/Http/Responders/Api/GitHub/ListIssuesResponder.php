<?php

namespace App\Http\Responders\Api\GitHub;

use App\Exceptions\GitHub\GitHubRateLimitException;
use App\Http\Requests\GitHub\ListIssuesRequest;
use App\Http\Resources\GitHub\GitHubIssueResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListIssuesResponder
{
    public function __invoke(ListIssuesRequest $request, Account $account): AnonymousResourceCollection|JsonResponse
    {
        $validated = $request->validated();

        $validated['filter'] ??= 'assigned';
        $validated['state'] ??= 'open';
        $validated['page'] ??= 1;
        $validated['per_page'] ??= 30;

        try {
            $data = (new GitHubService($account))->issues($validated);

            return GitHubIssueResource::collection($data)
                ->additional(['meta' => ['total_count' => count($data)]]);
        } catch (GitHubRateLimitException $e) {
            return response()->json(['error' => 'GitHub rate limit exceeded.'], 429, [
                'Retry-After' => $e->retryAfter,
            ]);
        }
    }
}
