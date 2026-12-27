<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\StoreCommentRequest;
use App\Http\Resources\Linear\CommentResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;

class CreateCommentResponder
{
    public function __invoke(StoreCommentRequest $request, Account $account, string $identifier): JsonResponse
    {
        $data = $account->linear()->createComment($identifier, $request->validated('body'), $request->validated('parent_id'));

        return (new CommentResource($data))->response()->setStatusCode(201);
    }
}
