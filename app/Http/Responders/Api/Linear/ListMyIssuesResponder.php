<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\ListMyIssuesRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListMyIssuesResponder
{
    public function __invoke(ListMyIssuesRequest $request, Account $account): AnonymousResourceCollection
    {
        $page = (new LinearService($account))->listMyIssues([...$request->validated(), 'include' => $request->includes()]);

        return IssueResource::collection($page['nodes'])->additional(LinearService::pageMeta($page['pageInfo']));
    }
}
