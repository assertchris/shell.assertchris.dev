<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\GetIssueRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;

class GetIssueResponder
{
    public function __invoke(GetIssueRequest $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource((new LinearService($account))->getIssue($identifier, $request->includes()));
    }
}
