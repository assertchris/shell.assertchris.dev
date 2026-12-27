<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Requests\GitHub\SearchPullsRequest;
use App\Http\Resources\GitHub\GitHubPullResource;
use App\Http\Resources\GitHub\GitHubSearchResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchPullsResponder
{
    public function __invoke(SearchPullsRequest $request, Account $account): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $params = array_filter([
            'page' => $validated['page'] ?? null,
            'per_page' => $validated['per_page'] ?? null,
        ]);

        $data = (new GitHubService($account))->searchPulls($validated['q'], $params);

        return (new GitHubSearchResource($data, GitHubPullResource::collection($data['items'] ?? [])))->respond();
    }
}
