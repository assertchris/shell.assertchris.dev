<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\MoveIssueRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;

class MoveIssueResponder
{
    public function __invoke(MoveIssueRequest $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource((new LinearService($account))->moveIssue($identifier, $request->validated('state'), $request->validated('state_id')));
    }
}
