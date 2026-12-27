<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Requests\GitHub\ListReposRequest;
use App\Http\Resources\GitHub\GitHubRepoResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListReposResponder
{
    public function __invoke(ListReposRequest $request, Account $account): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $validated['per_page'] ??= 30;
        $validated['page'] ??= 1;

        $data = (new GitHubService($account))->repos($validated);

        return GitHubRepoResource::collection($data)
            ->additional(['meta' => ['total_count' => count($data)]]);
    }
}
