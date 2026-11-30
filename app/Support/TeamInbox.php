<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Mail\Mailables\Address;

/**
 * Where the team reads what the platform sends it: new pros to approve, profile changes to review, jobs that need a
 * person, support tickets, contact messages, admin bookings. Set by ADMIN_BOOKING_EMAILS, the support address
 * when it is empty. More in docs/internal/audit/TeamInbox.md.
 */
final class TeamInbox
{
    /** @return list<string> */
    public static function addresses(): array
    {
        $configured = array_values(array_filter(array_map(static fn (mixed $address): string => trim(Typed::string($address)), (array) config('mail.admin_recipients')), static fn (string $address): bool => $address !== ''));

        return $configured !== [] ? $configured : [config()->string('mail.support_address')];
    }

    /** The Reply-To of an email the team sends a customer or a pro. */
    public static function replyTo(): Address
    {
        return new Address((string) config('mail.support_address'), 'Hometown Workforce');
    }
}
