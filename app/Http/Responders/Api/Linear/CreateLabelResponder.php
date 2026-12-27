<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\StoreLabelRequest;
use App\Http\Resources\Linear\LabelResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;

class CreateLabelResponder
{
    public function __invoke(StoreLabelRequest $request, Account $account): JsonResponse
    {
        $data = $account->linear()->createLabel($request->validated('name'), $request->validated('team_id'), $request->validated('color'));

        return (new LabelResource($data))->response()->setStatusCode(201);
    }
}
