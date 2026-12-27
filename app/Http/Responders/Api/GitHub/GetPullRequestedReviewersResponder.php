<?php

namespace App\Http\Responders\Api\GitHub;

use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetPullRequestedReviewersResponder
{
    public function __invoke(Request $request, Account $account, string $owner, string $repo, string $number): JsonResponse
    {
        $data = $account->github()->pullRequestedReviewers($owner, $repo, (int) $number);

        return response()->json($data);
    }
}
