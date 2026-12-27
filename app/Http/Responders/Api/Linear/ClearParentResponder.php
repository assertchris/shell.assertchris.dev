<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Resources\Linear\SubIssueResource;
use App\Models\Account;
use Illuminate\Http\Request;

class ClearParentResponder
{
    public function __invoke(Request $request, Account $account, string $identifier): SubIssueResource
    {
        return new SubIssueResource($account->linear()->setParent($identifier, null));
    }
}
