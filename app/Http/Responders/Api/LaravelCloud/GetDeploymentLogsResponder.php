<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Http\Requests\LaravelCloud\GetDeploymentLogsRequest;
use App\Http\Resources\LaravelCloud\LogResource;
use App\Models\Account;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GetDeploymentLogsResponder
{
    public function __invoke(GetDeploymentLogsRequest $request, Account $account, string $deployment): AnonymousResourceCollection
    {
        $query = $request->only(['from', 'to', 'cursor']);

        $data = $account->laravelCloud()->getDeploymentLogs($deployment, $query);

        return LogResource::collection($data['data'] ?? []);
    }
}
