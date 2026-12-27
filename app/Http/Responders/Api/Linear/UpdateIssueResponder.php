<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\UpdateIssueRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;

class UpdateIssueResponder
{
    public function __invoke(UpdateIssueRequest $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource($account->linear()->updateIssue($identifier, $request->validated()));
    }
}
