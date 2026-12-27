<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Http\Requests\LaravelCloud\PurgeEdgeCacheRequest;
use App\Models\Account;
use App\Services\LaravelCloudService;
use Illuminate\Http\JsonResponse;

class PurgeEdgeCacheResponder
{
    public function __invoke(PurgeEdgeCacheRequest $request, Account $account, string $environment): JsonResponse
    {
        $validated = $request->validated();

        $data = (new LaravelCloudService($account))->purgeEdgeCache($environment, $validated);

        return response()->json($data);
    }
}
