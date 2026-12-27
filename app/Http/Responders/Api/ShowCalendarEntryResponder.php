<?php

namespace App\Http\Responders\Api;

use App\Http\Resources\CalendarEntryResource;
use App\Models\Account;
use App\Services\CalendarService;
use Illuminate\Http\Request;

class ShowCalendarEntryResponder
{
    public function __construct(public CalendarService $calendarService) {}

    public function __invoke(Request $request, Account $account, string $eventId): CalendarEntryResource
    {
        $entry = $this->calendarService->getEntry($account, $eventId);

        return new CalendarEntryResource($entry);
    }
}
