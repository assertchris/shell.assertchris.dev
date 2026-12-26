<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\StoreLabelRequest;
use App\Http\Resources\Linear\LabelResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\JsonResponse;

class CreateLabelResponder
{
    public function __invoke(StoreLabelRequest $request, Account $account): JsonResponse
    {
        $data = (new LinearService($account))->createLabel($request->validated('name'), $request->validated('team_id'), $request->validated('color'));

        return (new LabelResource($data))->response()->setStatusCode(201);
    }
}
