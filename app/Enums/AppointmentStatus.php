<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\Typed;

/**
 * Appointment status, with the transitions the admin panel allows. The values are the words the rest of the system
 * stores and reads (bookings, both portals, the app, the reminders); older rows may still carry numbers, which LEGACY
 * maps. Acceptance by the pro is `accepted_at`, not a status.
 */
enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case OnRoute = 'on_route';
    case Arrived = 'arrived';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Declined = 'declined';
    case Rescheduled = 'rescheduled';

    /**
     * Older values still found in rows and history: numbers (2 is an accepted
     * booking, still scheduled) and the words of the first appointments migration.
     */
    private const array LEGACY = [
        '0' => 'pending',
        '1' => 'scheduled',
        '2' => 'scheduled',
        '3' => 'declined',
        '4' => 'in_progress',
        '5' => 'completed',
        '6' => 'cancelled',
        'accepted' => 'scheduled',
        'confirmed' => 'scheduled',
        'work_started' => 'in_progress',
        'work_complete' => 'completed',
        'finished' => 'completed',
    ];

    /** A stored value, a word or one of the old numbers. */
    public static function fromStored(mixed $value): ?self
    {
        $value = Typed::string($value);

        return self::tryFrom(self::LEGACY[$value] ?? $value);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Scheduled => 'Scheduled',
            self::OnRoute => 'On the way',
            self::Arrived => 'Arrived',
            self::InProgress => 'In progress',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Declined => 'Declined',
            self::Rescheduled => 'Rescheduled',
        };
    }

    /** What the admin's button says to move an appointment here. */
    public function action(): string
    {
        return match ($this) {
            self::Pending => 'Mark pending',
            self::Scheduled => 'Confirm appointment',
            self::OnRoute => 'Mark on the way',
            self::Arrived => 'Mark arrived',
            self::InProgress => 'Mark in progress',
            self::Completed => 'Mark completed',
            self::Cancelled => 'Cancel appointment',
            self::Declined => 'Decline',
            self::Rescheduled => 'Mark rescheduled',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled, self::Declined], strict: true);
    }

    /**
     * Pending → Scheduled, Declined or Cancelled. Scheduled or Rescheduled → On the way, In progress, Completed,
     * Declined or Cancelled (Completed straight away closes a job the pro finished but never marked). On the way →
     * Arrived, In progress or Cancelled. More in docs/internal/audit/AppointmentStatus.md.
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Scheduled, self::Declined, self::Cancelled], strict: true),
            self::Scheduled, self::Rescheduled => in_array($next, [self::OnRoute, self::InProgress, self::Completed, self::Declined, self::Cancelled], strict: true),
            self::OnRoute => in_array($next, [self::Arrived, self::InProgress, self::Cancelled], strict: true),
            self::Arrived => in_array($next, [self::InProgress, self::Cancelled], strict: true),
            self::InProgress => in_array($next, [self::Completed, self::Cancelled], strict: true),
            default => false,
        };
    }
}
