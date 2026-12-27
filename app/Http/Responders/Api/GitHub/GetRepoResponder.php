<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Resources\GitHub\GitHubRepoResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\Request;

class GetRepoResponder
{
    public function __invoke(Request $request, Account $account, string $owner, string $repo): GitHubRepoResource
    {
        $data = (new GitHubService($account))->repo($owner, $repo);

        if (empty($data)) {
            abort(404);
        }

        return new GitHubRepoResource($data);
    }
}
