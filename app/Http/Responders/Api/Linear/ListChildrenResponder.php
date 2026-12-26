<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\ListIssueRelationRequest;
use App\Http\Resources\Linear\SubIssueResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListChildrenResponder
{
    public function __invoke(ListIssueRelationRequest $request, Account $account, string $identifier): AnonymousResourceCollection
    {
        ['nodes' => $nodes, 'pageInfo' => $pageInfo] = (new LinearService($account))->listChildren($identifier, $request->validated());

        return SubIssueResource::collection($nodes)->additional(LinearService::pageMeta($pageInfo));
    }
}
