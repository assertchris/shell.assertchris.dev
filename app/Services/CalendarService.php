<?php

namespace App\Services;

use AC\LaravelTaggedCache\TaggedCache;
use App\Exceptions\Calendar\CalendarUnavailableException;
use App\Models\Account;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;
use Illuminate\Support\Facades\Log;
use Throwable;

class CalendarService
{
    protected function buildClient(): Client
    {
        $client = new Client;
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));

        return $client;
    }

    public function connect(Account $account): Calendar
    {
        return $this->guard(fn (): Calendar => $this->buildCalendar($account));
    }

    protected function buildCalendar(Account $account): Calendar
    {
        $client = $this->buildClient();

        $client->setAccessToken([
            'access_token' => $account->google_calendar_access_token,
            'refresh_token' => $account->google_calendar_refresh_token,
            'expires_in' => $account->google_calendar_token_expires_at
                ? $account->google_calendar_token_expires_at->diffInSeconds(now(), absolute: false)
                : 0,
            'created' => $account->google_calendar_token_expires_at
                ? $account->google_calendar_token_expires_at->subHour()->timestamp
                : 0,
        ]);

        if ($client->isAccessTokenExpired()) {
            $newToken = $client->fetchAccessTokenWithRefreshToken($account->google_calendar_refresh_token);

            $account->update([
                'google_calendar_access_token' => $newToken['access_token'],
                'google_calendar_token_expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3600),
            ]);

            $client->setAccessToken($newToken);
        }

        return new Calendar($client);
    }

    /**
     * @return array{items: array<int, array{id: string, title: string, start: string|null, end: string|null, location: string|null}>, nextPageToken: string|null}
     */
    public function listEntries(Account $account, int $maxResults = 50, ?string $pageToken = null): array
    {
        return TaggedCache::for(
            tags: ['calendar', "calendar:{$account->id}"],
            context: ['type' => 'entries', 'maxResults' => $maxResults, 'pageToken' => $pageToken],
        )->remember(config('cache.ttl.calendar.events'), fn () => $this->guard(function () use ($account, $maxResults, $pageToken) {
            $calendar = $this->connect($account);

            $params = [
                'maxResults' => $maxResults,
                'singleEvents' => true,
                'orderBy' => 'startTime',
                'timeMin' => now()->toRfc3339String(),
            ];

            if ($pageToken !== null) {
                $params['pageToken'] = $pageToken;
            }

            $events = $calendar->events->listEvents('primary', $params);

            $items = array_map(
                fn ($event) => [
                    'id' => $event->getId(),
                    'title' => $event->getSummary(),
                    'start' => $event->getStart()?->getDateTime() ?? $event->getStart()?->getDate(),
                    'end' => $event->getEnd()?->getDateTime() ?? $event->getEnd()?->getDate(),
                    'location' => $event->getLocation(),
                ],
                $events->getItems() ?? []
            );

            return [
                'items' => $items,
                'nextPageToken' => $events->getNextPageToken(),
            ];
        }));
    }

    /**
     * @param  array{summary: string, description?: string|null, location?: string|null, start: array{date_time: string, time_zone: string}, end: array{date_time: string, time_zone: string}}  $data
     * @return array{id: string, title: string, description: string|null, start: string|null, end: string|null, location: string|null, attendees: array<int, array{email: string, name: string|null, response_status: string|null}>, html_link: string|null}
     */
    public function createEntry(Account $account, array $data): array
    {
        return $this->guard(fn (): array => $this->insertEntry($account, $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function insertEntry(Account $account, array $data): array
    {
        $calendar = $this->connect($account);

        $event = new Event;
        $event->setSummary($data['summary']);

        if (isset($data['description'])) {
            $event->setDescription($data['description']);
        }

        if (isset($data['location'])) {
            $event->setLocation($data['location']);
        }

        $start = new EventDateTime;
        $start->setDateTime($data['start']['date_time']);
        $start->setTimeZone($data['start']['time_zone']);
        $event->setStart($start);

        $end = new EventDateTime;
        $end->setDateTime($data['end']['date_time']);
        $end->setTimeZone($data['end']['time_zone']);
        $event->setEnd($end);

        $created = $calendar->events->insert('primary', $event);

        $attendees = array_map(
            fn ($attendee) => [
                'email' => $attendee->getEmail(),
                'name' => $attendee->getDisplayName(),
                'response_status' => $attendee->getResponseStatus(),
            ],
            $created->getAttendees() ?? []
        );

        return [
            'id' => $created->getId(),
            'title' => $created->getSummary(),
            'description' => $created->getDescription(),
            'start' => $created->getStart()?->getDateTime() ?? $created->getStart()?->getDate(),
            'end' => $created->getEnd()?->getDateTime() ?? $created->getEnd()?->getDate(),
            'location' => $created->getLocation(),
            'attendees' => $attendees,
            'html_link' => $created->getHtmlLink(),
        ];
    }

    /**
     * @return array{id: string, title: string, description: string|null, start: string|null, end: string|null, location: string|null, attendees: array<int, array{email: string, name: string|null, response_status: string|null}>, html_link: string|null}
     */
    public function getEntry(Account $account, string $eventId): array
    {
        return TaggedCache::for(
            tags: ['calendar', "calendar:{$account->id}"],
            context: ['type' => 'event', 'eventId' => $eventId],
        )->remember(config('cache.ttl.calendar.event'), fn () => $this->guard(function () use ($account, $eventId) {
            $calendar = $this->connect($account);

            $event = $calendar->events->get('primary', $eventId);

            $attendees = array_map(
                fn ($attendee) => [
                    'email' => $attendee->getEmail(),
                    'name' => $attendee->getDisplayName(),
                    'response_status' => $attendee->getResponseStatus(),
                ],
                $event->getAttendees() ?? []
            );

            return [
                'id' => $event->getId(),
                'title' => $event->getSummary(),
                'description' => $event->getDescription(),
                'start' => $event->getStart()?->getDateTime() ?? $event->getStart()?->getDate(),
                'end' => $event->getEnd()?->getDateTime() ?? $event->getEnd()?->getDate(),
                'location' => $event->getLocation(),
                'attendees' => $attendees,
                'html_link' => $event->getHtmlLink(),
            ];
        }));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     *
     * @throws CalendarUnavailableException
     */
    private function guard(callable $work): mixed
    {
        try {
            return $work();
        } catch (CalendarUnavailableException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('Calendar request failed.', ['exception' => $e::class]);

            throw new CalendarUnavailableException('Calendar unavailable.', previous: $e);
        }
    }
}
