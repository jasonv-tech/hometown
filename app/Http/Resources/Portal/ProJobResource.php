<?php

declare(strict_types=1);

namespace App\Http\Resources\Portal;

use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\Customer;
use App\Models\User;
use App\Notifications\AppointmentNotifier;

/** A job as the pro's Jobs page and its detail show it: what, when, for whom, and how far along. */
final class ProJobResource
{
    private const array NOBODY = ['reachable' => false, 'has_account' => false, 'texts_off' => false];

    /**
     * @param  array{reachable: bool, has_account: bool, texts_off: bool}|null  $reach  who hears about it, when the list worked it out
     * @return array<string, mixed>
     */
    public static function of(Appointment $job, ?array $reach = null): array
    {
        $reach ??= resolve(AppointmentNotifier::class)->reach([$job])[$job->id] ?? self::NOBODY;

        return [
            'id' => $job->id,
            'title' => $job->display_service_title,
            'scheduled_at' => $job->scheduled_at?->toIso8601String(),
            'status' => $job->status,
            'past_due' => $job->isToClose(),
            // Taken off the calendar because it didn't happen: never shown as a cancellation.
            'did_not_happen' => $job->didNotHappen(),
            'earlier_today' => $job->isEarlierToday(),
            // On the way and started wait for the job's day: each texts the customer at once.
            'later_day' => $job->isForALaterDay(),
            'coming_up' => $job->isComingUp(),
            // In every answer, so a page that merges a moved or closed job drops the "accept" card too.
            'awaiting_acceptance' => $job->isAwaitingAcceptance(),
            'can_still_close' => $job->canStillBeClosed(),
            'price' => self::amount($job->price),
            // The range the customer was quoted, when there was one: the same figure they read.
            'price_min' => self::amount($job->price_min),
            'price_max' => self::amount($job->price_max),
            'address' => $job->service_address,
            // No street, only a ZIP, a town or nothing: the job's page says to ask for it.
            'needs_street' => $job->lacksAStreet(),
            'details' => $job->details,
            'customer' => self::customer($job, $reach),
        ];
    }

    /** @return array<string, mixed> the job after an action on its page, with the history line that action added */
    public static function withHistory(Appointment $job): array
    {
        return [...self::of($job), 'histories' => self::history($job)];
    }

    /** @return list<array{id: int, status: mixed, note: string|null, created_at: string|null}> */
    public static function history(Appointment $job): array
    {
        $lines = [];
        foreach (AppointmentHistory::query()->where('appointment_id', $job->id)->orderBy('id')->get() as $line) {
            $lines[] = ['id' => $line->id, 'status' => $line->status, 'note' => $line->readableNote(), 'created_at' => $line->created_at?->toIso8601String()];
        }

        return $lines;
    }

    /**
     * A job booked by text is filed under the pro, and its customer is the CRM record; otherwise the account that booked it.
     *
     * @param  array{reachable: bool, has_account: bool, texts_off: bool}  $reach
     * @return array<string, mixed>|null
     */
    private static function customer(Appointment $job, array $reach): ?array
    {
        if ($job->isFiledUnderThePro() || $job->standsInForTheCustomer()) {
            $record = $job->getRelationValue('customer');
            $record = $record instanceof Customer ? $record : null;

            return ['name' => $job->customerLabel() ?? '', 'email' => $record?->email, 'phone' => self::text($job->contact_phone) ?? $record->phone_e164 ?? self::appJobPhone($job), ...$reach];
        }

        $user = $job->getRelationValue('user');

        return $user instanceof User ? ['name' => $job->customerLabel() ?? '', 'email' => $user->email, 'phone' => self::text($job->contact_phone) ?? $user->phone, ...$reach] : null;
    }

    private static function appJobPhone(Appointment $job): ?string
    {
        $appJob = $job->getRelationValue('appJob');
        $customer = $appJob instanceof AppJob ? $appJob->getRelationValue('customer') : null;

        return $customer instanceof AppCustomer ? self::text($customer->phone) : null;
    }

    private static function amount(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
