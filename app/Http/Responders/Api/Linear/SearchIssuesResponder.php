<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\SearchIssuesRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchIssuesResponder
{
    public function __invoke(SearchIssuesRequest $request, Account $account): AnonymousResourceCollection
    {
        $page = (new LinearService($account))->searchIssues([...$request->validated(), 'include' => $request->includes()]);

        return IssueResource::collection($page['nodes'])->additional(LinearService::pageMeta($page['pageInfo']));
    }
}
