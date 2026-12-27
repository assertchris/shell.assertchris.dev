<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Requests\GitHub\ListUserIssuesRequest;
use App\Http\Resources\GitHub\GitHubIssueResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListUserIssuesResponder
{
    public function __invoke(ListUserIssuesRequest $request, Account $account): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $validated['state'] ??= 'open';
        $validated['page'] ??= 1;
        $validated['per_page'] ??= 30;

        $data = (new GitHubService($account))->userIssues($validated);

        return GitHubIssueResource::collection($data)
            ->additional(['meta' => ['total_count' => count($data)]]);
    }
}
