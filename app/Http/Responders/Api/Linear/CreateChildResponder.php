<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\StoreSubIssueRequest;
use App\Http\Resources\Linear\SubIssueResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\JsonResponse;

class CreateChildResponder
{
    public function __invoke(StoreSubIssueRequest $request, Account $account, string $identifier): JsonResponse
    {
        $data = (new LinearService($account))->createSubIssue($identifier, $request->validated());

        return (new SubIssueResource($data))->response()->setStatusCode(201);
    }
}
