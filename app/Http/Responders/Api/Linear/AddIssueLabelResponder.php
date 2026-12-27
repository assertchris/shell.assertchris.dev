<?php

namespace App\Http\Responders\Api\Linear;

use App\Http\Requests\Linear\AddIssueLabelRequest;
use App\Http\Resources\Linear\LabelResource;
use App\Models\Account;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AddIssueLabelResponder
{
    public function __invoke(AddIssueLabelRequest $request, Account $account, string $identifier): AnonymousResourceCollection
    {
        return LabelResource::collection($account->linear()->addIssueLabel($identifier, $request->validated('label_id')));
    }
}
