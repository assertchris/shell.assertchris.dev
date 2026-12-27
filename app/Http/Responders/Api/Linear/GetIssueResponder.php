<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\GetIssueRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;

class GetIssueResponder
{
    public function __invoke(GetIssueRequest $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource($account->linear()->getIssue($identifier, $request->includes()));
    }
}
