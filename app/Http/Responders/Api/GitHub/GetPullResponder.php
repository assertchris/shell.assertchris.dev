<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Resources\GitHub\GitHubPullResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\Request;

class GetPullResponder
{
    public function __invoke(Request $request, Account $account, string $owner, string $repo, string $number): GitHubPullResource
    {
        $pullNumber = (int) $number;

        $data = (new GitHubService($account))->pull($owner, $repo, $pullNumber);

        if (empty($data)) {
            abort(404);
        }

        return new GitHubPullResource($data);
    }
}
