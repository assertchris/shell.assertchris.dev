<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Resources\Linear\LabelResource;
use App\Models\Account;
use App\Services\LinearService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RemoveIssueLabelResponder
{
    public function __invoke(Request $request, Account $account, string $identifier, string $label): AnonymousResourceCollection
    {
        return LabelResource::collection((new LinearService($account))->removeIssueLabel($identifier, $label));
    }
}
