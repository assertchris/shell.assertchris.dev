<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\UpdateCommentRequest;
use App\Http\Resources\Linear\CommentResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\JsonResponse;

class UpdateCommentResponder
{
    public function __invoke(UpdateCommentRequest $request, Account $account, string $comment): JsonResponse
    {
        $data = (new LinearService($account))->updateComment($comment, $request->validated('body'));

        return (new CommentResource($data))->response()->setStatusCode(200);
    }
}
