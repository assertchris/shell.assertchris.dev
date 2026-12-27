<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StopEnvironmentResponder
{
    public function __invoke(Request $request, Account $account, string $environment): JsonResponse
    {
        $data = $account->laravelCloud()->stopEnvironment($environment);

        return response()->json($data);
    }
}
