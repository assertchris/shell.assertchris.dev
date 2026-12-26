<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\ListLabelsRequest;
use App\Http\Resources\Linear\LabelResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListLabelsResponder
{
    public function __invoke(ListLabelsRequest $request, Account $account): AnonymousResourceCollection
    {
        ['nodes' => $nodes, 'pageInfo' => $pageInfo] = (new LinearService($account))->listLabels($request->validated());

        return LabelResource::collection($nodes)->additional(LinearService::pageMeta($pageInfo));
    }
}
