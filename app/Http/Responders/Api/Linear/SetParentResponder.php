<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\SetParentRequest;
use App\Http\Resources\Linear\SubIssueResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\JsonResponse;

class SetParentResponder
{
    public function __invoke(SetParentRequest $request, Account $account, string $identifier): JsonResponse
    {
        $data = (new LinearService($account))->setParent($identifier, $request->validated('parent_id'));

        return (new SubIssueResource($data))->response()->setStatusCode(200);
    }
}
