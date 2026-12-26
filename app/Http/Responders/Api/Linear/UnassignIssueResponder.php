<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Request;

class UnassignIssueResponder
{
    public function __invoke(Request $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource((new LinearService($account))->assignIssue($identifier, null));
    }
}
