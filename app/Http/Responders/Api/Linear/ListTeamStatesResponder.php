<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Resources\Linear\WorkflowStateResource;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListTeamStatesResponder
{
    public function __invoke(Request $request, Account $account, string $team): AnonymousResourceCollection
    {
        return WorkflowStateResource::collection($account->linear()->listWorkflowStates($team));
    }
}
