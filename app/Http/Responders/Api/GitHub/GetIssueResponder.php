<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Resources\GitHub\GitHubIssueResource;
use App\Models\Account;
use App\Services\GitHubService;
use Illuminate\Http\Request;

class GetIssueResponder
{
    public function __invoke(Request $request, Account $account, string $owner, string $repo, string $number): GitHubIssueResource
    {
        $data = (new GitHubService($account))->issue($owner, $repo, (int) $number);

        if (empty($data)) {
            abort(404);
        }

        return new GitHubIssueResource($data);
    }
}
