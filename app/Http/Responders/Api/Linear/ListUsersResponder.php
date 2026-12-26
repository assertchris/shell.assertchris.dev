<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\ListUsersRequest;
use App\Http\Resources\Linear\UserResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListUsersResponder
{
    public function __invoke(ListUsersRequest $request, Account $account): AnonymousResourceCollection
    {
        $page = (new LinearService($account))->listUsers($request->validated());

        return UserResource::collection($page['nodes'])->additional(LinearService::pageMeta($page['pageInfo']));
    }
}
