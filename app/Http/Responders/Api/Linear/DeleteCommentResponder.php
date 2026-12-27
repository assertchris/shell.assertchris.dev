<?php

namespace App\Http\Responders\Api\Linear;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DeleteCommentResponder
{
    public function __invoke(Request $request, Account $account, string $comment): Response
    {
        $account->linear()->deleteComment($comment);

        return response()->noContent();
    }
}
