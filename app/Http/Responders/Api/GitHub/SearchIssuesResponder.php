<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Requests\GitHub\SearchIssuesRequest;
use App\Http\Resources\GitHub\GitHubPullResource;
use App\Http\Resources\GitHub\GitHubSearchResource;
use App\Models\Account;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchIssuesResponder
{
    public function __invoke(SearchIssuesRequest $request, Account $account): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $params = array_filter([
            'page' => $validated['page'] ?? null,
            'per_page' => $validated['per_page'] ?? null,
        ]);

        $data = $account->github()->searchIssues($validated['q'], $params);

        return (new GitHubSearchResource($data, GitHubPullResource::collection($data['items'] ?? [])))->respond();
    }
}
