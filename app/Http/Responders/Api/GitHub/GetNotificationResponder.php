<?php

namespace App\Http\Responders\Api\GitHub;

use App\Http\Resources\GitHub\GitHubNotificationResource;
use App\Models\Account;
use Illuminate\Http\Request;

class GetNotificationResponder
{
    public function __invoke(Request $request, Account $account, string $thread_id): GitHubNotificationResource
    {
        $data = $account->github()->notification($thread_id);

        if (empty($data)) {
            abort(404);
        }

        return new GitHubNotificationResource($data);
    }
}
