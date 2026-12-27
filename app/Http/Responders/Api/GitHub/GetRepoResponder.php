<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Resources\GitHub\GitHubRepoResource;
use App\Models\Account;
use Illuminate\Http\Request;

class GetRepoResponder
{
    public function __invoke(Request $request, Account $account, string $owner, string $repo): GitHubRepoResource
    {
        $data = $account->github()->repo($owner, $repo);

        if (empty($data)) {
            abort(404);
        }

        return new GitHubRepoResource($data);
    }
}
