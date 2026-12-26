<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\ListIssueRelationRequest;
use App\Http\Resources\Linear\AttachmentResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListAttachmentsResponder
{
    public function __invoke(ListIssueRelationRequest $request, Account $account, string $identifier): AnonymousResourceCollection
    {
        ['nodes' => $nodes, 'pageInfo' => $pageInfo] = (new LinearService($account))->listAttachments($identifier, $request->validated());

        return AttachmentResource::collection($nodes)->additional(LinearService::pageMeta($pageInfo));
    }
}
