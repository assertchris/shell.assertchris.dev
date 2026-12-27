<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurgeQueueResponder
{
    public function __invoke(Request $request, Account $account, string $instance): JsonResponse
    {
        $data = $account->laravelCloud()->purgeQueue($instance);

        return response()->json($data);
    }
}
