<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Http\Resources\LaravelCloud\EnvironmentResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetEnvironmentResponder
{
    public function __invoke(Request $request, Account $account, string $environment): EnvironmentResource|JsonResponse
    {
        $data = $account->laravelCloud()->getEnvironment($environment);

        if (empty($data)) {
            abort(404);
        }

        return new EnvironmentResource($data);
    }
}
