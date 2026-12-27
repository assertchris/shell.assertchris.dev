<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\ListTeamsRequest;
use App\Http\Resources\Linear\TeamResource;
use App\Models\Account;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListTeamsResponder
{
    public function __invoke(ListTeamsRequest $request, Account $account): AnonymousResourceCollection
    {
        return TeamResource::collection($account->linear()->listTeams($request->validated('q')));
    }
}
