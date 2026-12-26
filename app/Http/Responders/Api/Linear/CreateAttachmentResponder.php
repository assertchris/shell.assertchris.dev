<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\StoreAttachmentRequest;
use App\Http\Resources\Linear\AttachmentResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\JsonResponse;

class CreateAttachmentResponder
{
    public function __invoke(StoreAttachmentRequest $request, Account $account, string $identifier): JsonResponse
    {
        $data = (new LinearService($account))->attachUrl($identifier, $request->validated('url'), $request->validated('title'));

        return (new AttachmentResource($data))->response()->setStatusCode(201);
    }
}
