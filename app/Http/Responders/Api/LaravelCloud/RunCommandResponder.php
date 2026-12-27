<?php

namespace App\Http\Responders\Api\LaravelCloud;

use App\Http\Requests\LaravelCloud\RunCommandRequest;
use App\Http\Resources\LaravelCloud\CommandResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;

class RunCommandResponder
{
    public function __invoke(RunCommandRequest $request, Account $account, string $environment): CommandResource|JsonResponse
    {
        $validated = $request->validated();

        $data = $account->laravelCloud()->runCommand($environment, $validated);

        return new CommandResource($data);
    }
}
