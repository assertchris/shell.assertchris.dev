<?php

namespace App\Http\Responders\Api;

use AC\LaravelTaggedCache\TaggedCache;
use App\Http\Requests\Calendar\CreateEntryRequest;
use App\Http\Resources\CalendarEntryResource;
use App\Models\Account;
use App\Services\CalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CreateCalendarEntryResponder
{
    public function __construct(public CalendarService $calendarService) {}

    public function __invoke(CreateEntryRequest $request, Account $account): JsonResponse
    {
        $validated = $request->validated();

        $entry = $this->calendarService->createEntry($account, $validated);

        TaggedCache::for(tags: ["calendar:{$account->id}"])->flush();

        return (new CalendarEntryResource($entry))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
