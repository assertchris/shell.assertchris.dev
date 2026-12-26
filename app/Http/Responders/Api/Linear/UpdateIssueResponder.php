<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\UpdateIssueRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;

class UpdateIssueResponder
{
    public function __invoke(UpdateIssueRequest $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource((new LinearService($account))->updateIssue($identifier, $request->validated()));
    }
}
