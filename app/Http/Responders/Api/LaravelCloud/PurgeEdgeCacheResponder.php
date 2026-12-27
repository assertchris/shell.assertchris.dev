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

        $provided = array_filter(array_intersect_key($validated, array_flip(['path', 'prefix', 'tag'])));

        if (count($provided) !== 1) {
            return response()->json(['error' => 'Exactly one of path, prefix, or tag must be provided.'], 422);
        }

        $data = (new LaravelCloudService($account))->purgeEdgeCache($environment, $validated);

        return response()->json($data);
    }
}
