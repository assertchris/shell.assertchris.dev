<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\CreateIssueRequest;
use App\Http\Resources\Linear\IssueResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\JsonResponse;

class CreateIssueResponder
{
    public function __invoke(CreateIssueRequest $request, Account $account): JsonResponse
    {
        $issue = (new LinearService($account))->createIssue($request->validated());

        return (new IssueResource($issue))->response()->setStatusCode(201);
    }
}
