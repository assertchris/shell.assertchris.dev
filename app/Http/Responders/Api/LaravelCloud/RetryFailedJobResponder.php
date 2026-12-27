<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RetryFailedJobResponder
{
    public function __invoke(Request $request, Account $account, string $instance, string $job): JsonResponse
    {
        $data = $account->laravelCloud()->retryFailedJob($instance, $job);

        return response()->json($data);
    }
}
