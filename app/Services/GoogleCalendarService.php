<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\GoogleCalendarTokenExpiredException;
use App\Models\Appointment;
use App\Models\GoogleCalendarToken;
use App\Models\SyncedCalendarEvent;
use App\Models\User;
use App\Services\Calendar\CalendarEventFor;
use App\Support\Typed;
use Exception;
use Google\Client as GoogleClient;
use Google\Service\Calendar as GoogleCalendarApi;
use Google\Service\Calendar\Event as GoogleEvent;
use Google\Service\Calendar\EventDateTime;
use Google\Service\Calendar\Resource\Events;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** A pro's or a customer's Google calendar: connecting it, reading what keeps them busy and putting their bookings on it. */
class GoogleCalendarService
{
    private readonly GoogleClient $client;

    public function __construct()
    {
        $this->client = new GoogleClient;
        $this->client->setClientId(Typed::string(config('services.google.client_id')));
        $this->client->setClientSecret(Typed::string(config('services.google.client_secret')));
        $this->client->setRedirectUri(Typed::string(config('services.google.calendar_redirect')));
        // The calendar scope is asked for only when the calendar is connected.
        $this->client->setAccessType('offline');
        $this->client->setPrompt('consent');
    }

    /** Stores the tokens Google hands back when the user connects their calendar. */
    public function handleCallback(string $code, User $user): GoogleCalendarToken
    {
        $answer = $this->client->fetchAccessTokenWithAuthCode($code);
        $this->refuseAnError($answer, 'Google OAuth error: ');

        $expiresAt = Date::now()->addSeconds(Typed::int($answer['expires_in'] ?? null, 3600));
        $token = GoogleCalendarToken::query()->updateOrCreate(['user_id' => $user->id], [
            'access_token' => Typed::string($answer['access_token'] ?? null),
            'refresh_token' => Typed::filled($answer['refresh_token'] ?? null),
            'token_expires_at' => $expiresAt,
            'is_active' => true,
            'calendar_id' => 'primary',
        ]);
        Log::info('[GoogleCalendarService] User connected calendar', ['user_id' => $user->id, 'expires_at' => $expiresAt->toIso8601String()]);

        return $token;
    }

    /**
     * The events on the user's calendar between two moments; none when it is not connected or Google fails.
     *
     * @return list<array{id: string, title: string, description: ?string, start: string, end: string, is_all_day: bool, status: ?string, location: ?string}>
     */
    public function getEvents(User $user, Carbon $from, Carbon $to): array
    {
        $token = $this->activeToken($user);
        if (! $token instanceof GoogleCalendarToken) {
            return [];
        }

        try {
            $events = $this->connect($token)->listEvents(Typed::string($token->calendar_id), [
                'timeMin' => $from->toRfc3339String(),
                'timeMax' => $to->toRfc3339String(),
                'singleEvents' => true,
                'orderBy' => 'startTime',
                'maxResults' => 250,
            ]);

            return array_map($this->event(...), array_values(array_filter($events->getItems(), static fn (mixed $event): bool => $event instanceof GoogleEvent)));
        } catch (GoogleCalendarTokenExpiredException $expired) {
            throw $expired;
        } catch (GoogleServiceException $refused) {
            $this->failedRead($user, $refused);
        } catch (Exception $exception) {
            Log::error('[GoogleCalendarService] Failed to get events', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
        }

        return [];
    }

    /** Puts a booking on the user's calendar and returns the event's id, or null when it could not. */
    public function createEvent(User $user, Appointment $appointment): ?string
    {
        $token = $this->activeToken($user);
        $hours = CalendarEventFor::hours($appointment, $user);
        if (! $token instanceof GoogleCalendarToken || $hours === null) {
            return null;
        }

        try {
            $created = $this->connect($token)->insert(Typed::string($token->calendar_id), new GoogleEvent([
                'summary' => CalendarEventFor::title($appointment),
                'description' => CalendarEventFor::description($appointment),
                ...$hours,
            ]));
            Log::info('[GoogleCalendarService] Event created', ['user_id' => $user->id, 'appointment_id' => $appointment->id, 'google_event_id' => $created->getId()]);

            return $created->getId();
        } catch (GoogleCalendarTokenExpiredException $expired) {
            throw $expired;
        } catch (Exception $exception) {
            Log::error('[GoogleCalendarService] Failed to create event', ['user_id' => $user->id, 'appointment_id' => $appointment->id, 'error' => $exception->getMessage()]);

            return null;
        }
    }

    /** Moves the booking's event to its new hours and text. */
    public function updateEvent(User $user, string $eventId, Appointment $appointment): bool
    {
        $token = $this->activeToken($user);
        $hours = CalendarEventFor::hours($appointment, $user);
        if (! $token instanceof GoogleCalendarToken || $hours === null) {
            return false;
        }

        try {
            $calendar = Typed::string($token->calendar_id);
            $api = $this->connect($token);
            $event = $api->get($calendar, $eventId);
            $event->setStart(new EventDateTime($hours['start']));
            $event->setEnd(new EventDateTime($hours['end']));
            $event->setSummary(CalendarEventFor::title($appointment));
            $event->setDescription(CalendarEventFor::description($appointment));
            $api->update($calendar, $eventId, $event);
            Log::info('[GoogleCalendarService] Event updated', ['user_id' => $user->id, 'appointment_id' => $appointment->id, 'google_event_id' => $eventId]);

            return true;
        } catch (GoogleCalendarTokenExpiredException $expired) {
            throw $expired;
        } catch (Exception $exception) {
            Log::error('[GoogleCalendarService] Failed to update event', ['user_id' => $user->id, 'google_event_id' => $eventId, 'error' => $exception->getMessage()]);

            return false;
        }
    }

    /** Copies the next days of the user's calendar here, replacing what was copied before. */
    public function syncUserEvents(User $user, int $daysAhead = 30): void
    {
        $token = $this->activeToken($user);
        if (! $token instanceof GoogleCalendarToken) {
            return;
        }

        $from = Date::now();
        $events = $this->getEvents($user, $from, $from->copy()->addDays($daysAhead));
        $user->syncedCalendarEvents()->where('start_at', '>=', $from)->delete();
        foreach ($events as $event) {
            if ($event['status'] !== 'cancelled') {
                $this->keep($user, $event);
            }
        }

        $token->update(['last_sync_at' => Date::now()]);
        Log::info('[GoogleCalendarService] Sync completed', ['user_id' => $user->id, 'events_synced' => count($events)]);
    }

    /** Syncs before an availability check unless the last sync is recent, so the check reads fresh data without a call each time. */
    public function syncIfStale(User $user, int $staleMinutes = 5): void
    {
        $token = $this->activeToken($user);
        if (! $token instanceof GoogleCalendarToken || ($token->last_sync_at !== null && $token->last_sync_at->diffInMinutes(Date::now()) < $staleMinutes)) {
            return;
        }

        try {
            $this->syncUserEvents($user);
        } catch (GoogleCalendarTokenExpiredException) {
            Log::warning('[GoogleCalendarService] Token expired during stale sync', ['user_id' => $user->id]);
        } catch (Exception $exception) {
            Log::warning('[GoogleCalendarService] Stale sync failed', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
        }
    }

    /** @return array{id: string, title: string, description: ?string, start: string, end: string, is_all_day: bool, status: ?string, location: ?string} */
    private function event(GoogleEvent $event): array
    {
        $start = $event->getStart();
        $end = $event->getEnd();
        $timed = Typed::filled($start->getDateTime());

        return [
            'id' => Typed::string($event->getId()),
            'title' => Typed::filled($event->getSummary()) ?? '(No title)',
            'description' => Typed::filled($event->getDescription()),
            'start' => $timed ?? Typed::string($start->getDate()),
            'end' => Typed::filled($end->getDateTime()) ?? Typed::string($end->getDate()),
            'is_all_day' => $timed === null,
            'status' => Typed::filled($event->getStatus()),
            'location' => Typed::filled($event->getLocation()),
        ];
    }

    /** @param  array<array-key, mixed>  $answer */
    private function refuseAnError(array $answer, string $prefix): void
    {
        if (isset($answer['error'])) {
            throw new RuntimeException($prefix.Typed::string($answer['error_description'] ?? $answer['error']));
        }
    }

    /** @param  array{id: string, title: string, description: ?string, start: string, end: string, is_all_day: bool, status: ?string, location: ?string}  $event */
    private function keep(User $user, array $event): void
    {
        try {
            $startAt = Date::parse($event['start']);
            $endAt = Date::parse($event['end']);
            SyncedCalendarEvent::query()->updateOrCreate(['user_id' => $user->id, 'google_event_id' => $event['id']], [
                'title' => $event['title'],
                'description' => $event['description'],
                'start_at' => $event['is_all_day'] ? $startAt->startOfDay() : $startAt,
                'end_at' => $event['is_all_day'] ? $endAt->endOfDay() : $endAt,
                'status' => $event['status'] ?? 'confirmed',
                'is_all_day' => $event['is_all_day'],
                'metadata' => ['location' => $event['location']],
            ]);
        } catch (Exception $exception) {
            Log::warning('[GoogleCalendarService] Failed to sync event', ['user_id' => $user->id, 'event_id' => $event['id'], 'error' => $exception->getMessage()]);
        }
    }

    private function activeToken(User $user): ?GoogleCalendarToken
    {
        $token = $user->googleCalendarToken;

        return $token instanceof GoogleCalendarToken && $token->is_active === true ? $token : null;
    }

    /** The calendar's events on the user's token, refreshed first when it is about to expire. */
    private function connect(GoogleCalendarToken $token): Events
    {
        $this->refreshIfNeeded($token);
        $this->client->setAccessToken(['access_token' => $token->access_token, 'refresh_token' => $token->refresh_token]);
        $events = new GoogleCalendarApi($this->client)->events;

        return $events instanceof Events ? $events : throw new RuntimeException('The Google client has no calendar events resource.');
    }

    /** @throws GoogleCalendarTokenExpiredException when there is no refresh token or Google refuses it; the connection is turned off */
    private function refreshIfNeeded(GoogleCalendarToken $token): void
    {
        if (! $token->needsRefresh()) {
            return;
        }

        $owner = $token->user;
        if (Typed::filled($token->refresh_token) === null || ! $owner instanceof User) {
            $token->update(['is_active' => false]);

            throw new GoogleCalendarTokenExpiredException($owner ?? new User);
        }

        try {
            $this->client->setAccessToken(['access_token' => $token->access_token, 'refresh_token' => $token->refresh_token, 'expires_in' => 0]);
            $answer = $this->client->fetchAccessTokenWithRefreshToken();
            $this->refuseAnError($answer, '');
            $token->update([
                'access_token' => Typed::string($answer['access_token'] ?? null),
                'token_expires_at' => Date::now()->addSeconds(Typed::int($answer['expires_in'] ?? null, 3600)),
            ]);
            Log::debug('[GoogleCalendarService] Token refreshed', ['user_id' => $token->user_id]);
        } catch (Exception $exception) {
            Log::warning('[GoogleCalendarService] Token refresh failed', ['user_id' => $token->user_id, 'error' => $exception->getMessage()]);
            $token->update(['is_active' => false]);

            throw new GoogleCalendarTokenExpiredException($owner);
        }
    }

    /**
     * A Google sign-in without the calendar scope answers 403 on every read. Asking again changes nothing,
     * so that connection is turned off once and the calendar shows as not connected.
     */
    private function failedRead(User $user, GoogleServiceException $e): void
    {
        if ($e->getCode() === 403 && in_array('insufficientPermissions', array_column($e->getErrors() ?? [], 'reason'), true)) {
            GoogleCalendarToken::query()->where('user_id', $user->id)->update(['is_active' => false]);
            Log::warning('[GoogleCalendarService] Calendar scope missing, connection turned off', ['user_id' => $user->id]);

            return;
        }

        Log::error('[GoogleCalendarService] Failed to get events', ['user_id' => $user->id, 'error' => $e->getMessage()]);
    }
}
