<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\GoogleCalendarToken;
use App\Models\SyncedCalendarEvent;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** The Google calendar an account connected, and the events copied from it. */
trait ConnectsGoogleCalendar
{
    /** @return HasOne<GoogleCalendarToken, $this> */
    public function googleCalendarToken(): HasOne
    {
        return $this->hasOne(GoogleCalendarToken::class);
    }

    /** @return HasMany<SyncedCalendarEvent, $this> */
    public function syncedCalendarEvents(): HasMany
    {
        return $this->hasMany(SyncedCalendarEvent::class);
    }

    /**
     * Check if user has an active Google Calendar connection.
     */
    public function hasGoogleCalendarConnected(): bool
    {
        return $this->googleCalendarToken()
            ->where('is_active', true)
            ->exists();
    }
}
