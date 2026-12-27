<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use Illuminate\Http\Request;

class AssignIssueToMeResponder
{
    public function __invoke(Request $request, Account $account, string $identifier): IssueResource
    {
        return new IssueResource($account->linear()->assignIssueToViewer($identifier));
    }
}
