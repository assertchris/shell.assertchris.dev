<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\ListIssueRelationRequest;
use App\Http\Resources\Linear\IssueHistoryResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListIssueHistoryResponder
{
    public function __invoke(ListIssueRelationRequest $request, Account $account, string $identifier): AnonymousResourceCollection
    {
        ['nodes' => $nodes, 'pageInfo' => $pageInfo] = (new LinearService($account))->listHistory($identifier, $request->validated());

        return IssueHistoryResource::collection($nodes)->additional(LinearService::pageMeta($pageInfo));
    }
}
