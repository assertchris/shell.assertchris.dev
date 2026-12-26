<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\AssignIssueRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;

class AssignIssueResponder
{
    public function __invoke(AssignIssueRequest $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource((new LinearService($account))->assignIssue($identifier, $request->validated('assignee_id')));
    }
}
