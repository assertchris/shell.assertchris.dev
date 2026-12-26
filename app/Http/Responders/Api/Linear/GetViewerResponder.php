<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Resources\Linear\ViewerResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetViewerResponder
{
    public function __invoke(Request $request, Account $account): ViewerResource|JsonResponse
    {
        $data = (new LinearService($account))->getViewer();

        if (empty($data['viewer'])) {
            abort(404);
        }

        return new ViewerResource($data);
    }
}
