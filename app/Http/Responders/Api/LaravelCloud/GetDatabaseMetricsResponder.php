<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Http\Resources\LaravelCloud\MetricsResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetDatabaseMetricsResponder
{
    public function __invoke(Request $request, Account $account, string $database): MetricsResource|JsonResponse
    {
        $query = $request->only(['period']);

        $data = $account->laravelCloud()->getDatabaseMetrics($database, $query);

        if (empty($data)) {
            abort(404);
        }

        return new MetricsResource($data);
    }
}
