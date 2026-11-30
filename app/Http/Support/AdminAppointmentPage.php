<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\CallDraft;
use App\Models\Company;
use App\Models\ListingPackage;
use App\Notifications\AppointmentNotifier;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

/** One appointment as the team's detail page shows it. */
final class AdminAppointmentPage
{
    /** @return array<string, mixed> */
    public static function props(Appointment $appointment): array
    {
        $relations = [
            'user:id,first_name,last_name,email,phone',
            'user.addresses',
            'company:id,name,owner_id,is_admin',
            'histories' => static fn (QueryBuilder $history): QueryBuilder => $history->latest()->limit(30),
            'histories.actor:id,first_name,last_name',
        ];
        // A booking Homie made reads its service from the appointment; only one made by hand shows its listing and packages.
        if ($appointment->created_by_ai !== true && $appointment->listing_id !== null) {
            $relations[] = 'listing:id,title,description,company_id';
            $relations[] = 'listing.packages';
        }

        $appointment->load($relations);
        $status = AppointmentStatus::fromStored($appointment->status);

        return [
            'appointment' => $appointment,
            'customer_without_account' => self::customerWithoutAccount($appointment),
            // Why the team ended it, as they wrote it.
            'team_note' => $appointment->getMeta('team_note'),
            'later_day' => $appointment->isForALaterDay(),
            // No house number: the area it is in, and the page says the street is missing.
            'area' => $appointment->lacksAStreet() ? $appointment->area() : null,
            'chat' => AdminAppointmentChats::dispatch($appointment),
            'ai_chat' => AdminAppointmentChats::booking($appointment),
            'assignable_companies' => self::assignableCompanies(),
            'can_reassign' => $appointment->canGoToAnotherPro(),
            'selected_package' => self::package($appointment),
            'history' => array_values($appointment->histories->map(self::historyEntry(...))->all()),
            'related_drafts' => CallDraft::query()->where('appointment_id', $appointment->id)->get(['id', 'status', 'phone_e164', 'updated_at']),
            'allowed_transitions' => $status instanceof AppointmentStatus ? self::transitions($appointment, $status) : [],
            'current_status_label' => $status?->label() ?? 'Unknown',
        ];
    }

    /**
     * Where the team can take the job from here. On the way, arrived and started only on the job's day, since on the
     * way and started text the customer at once; declining only before its hour, after which it is done or it did not
     * happen; and a request with no time yet is confirmed by the time the pro gives it.
     *
     * @return list<array{value: string, label: string, destructive: bool}>
     */
    private static function transitions(Appointment $appointment, AppointmentStatus $current): array
    {
        if ($current->isTerminal()) {
            return [];
        }

        $waits = self::waitsFor($appointment);
        $allowed = [];
        foreach (AppointmentStatus::cases() as $candidate) {
            if ($current->canTransitionTo($candidate) && ! in_array($candidate, $waits, true)) {
                $allowed[] = self::transitionRow($appointment, $candidate);
            }
        }

        // To close, done comes first, as the pro's "It's done".
        if ($appointment->isToClose()) {
            usort($allowed, static fn (array $a, array $b): int => ($b['value'] === AppointmentStatus::Completed->value) <=> ($a['value'] === AppointmentStatus::Completed->value));
        }

        return $allowed;
    }

    /**
     * A visit whose hour has passed is not cancelled: it didn't happen, as the pro's portal says it.
     *
     * @return array{value: string, label: string, destructive: bool}
     */
    private static function transitionRow(Appointment $appointment, AppointmentStatus $candidate): array
    {
        $label = $candidate === AppointmentStatus::Cancelled && $appointment->isToClose() ? 'It didn’t happen' : $candidate->action();

        return ['value' => $candidate->value, 'label' => $label, 'destructive' => in_array($candidate, [AppointmentStatus::Cancelled, AppointmentStatus::Declined], true)];
    }

    /** @return list<AppointmentStatus> */
    private static function waitsFor(Appointment $appointment): array
    {
        $onTheDay = [AppointmentStatus::OnRoute, AppointmentStatus::Arrived, AppointmentStatus::InProgress];

        return [
            ...($appointment->isOffItsDay() || $appointment->scheduled_at === null ? $onTheDay : []),
            ...($appointment->isToClose() ? [AppointmentStatus::Declined] : []),
            ...($appointment->scheduled_at === null ? [AppointmentStatus::Scheduled] : []),
        ];
    }

    /** @return array<string, mixed> */
    private static function historyEntry(AppointmentHistory $entry): array
    {
        $actor = $entry->actor;

        return [
            'id' => $entry->id,
            'status' => $entry->status,
            'status_label' => AppointmentStatus::fromStored($entry->status)?->label() ?? "Status {$entry->status}",
            'note' => $entry->readableNote(),
            'actor' => $actor !== null ? trim("{$actor->first_name} {$actor->last_name}") : 'System',
            'created_at' => $entry->created_at?->toIso8601String(),
        ];
    }

    /**
     * The companies the team can move a job to, as a dropdown: the admin company first, then every active one whose
     * owner is an active, verified contractor.
     *
     * @return list<array<string, mixed>>
     */
    private static function assignableCompanies(): array
    {
        return array_values(Company::query()->dispatchable()->orderByDesc('is_admin')->orderBy('name')
            ->get(['id', 'name', 'is_admin', 'service_area', 'zipcode', 'business_phone'])
            ->map(static fn (Company $company): array => [
                'id' => $company->id,
                'name' => $company->name,
                'is_admin' => $company->is_admin === true,
                'service_area' => $company->service_area,
                'zipcode' => $company->zipcode,
                'phone' => $company->business_phone,
            ])->all());
    }

    /**
     * Booked by text, or put on the calendar by the pro: the account on the row is the pro's own or the app's
     * placeholder, and the customer is the pro's record of them.
     *
     * @return array<string, mixed>|null
     */
    private static function customerWithoutAccount(Appointment $appointment): ?array
    {
        if (! $appointment->isFiledUnderThePro() && ! $appointment->standsInForTheCustomer()) {
            return null;
        }

        $appointment->loadMissing(['customer:id,first_name,last_name,email,phone_e164', 'appJob.customer']);
        $reach = resolve(AppointmentNotifier::class)->reach([$appointment])[$appointment->id] ?? ['reachable' => false, 'texts_off' => false];
        $phone = $appointment->contact_phone;

        return [
            'name' => $appointment->customerLabel(),
            'phone' => $phone !== null && $phone !== '' ? $phone : ($appointment->customer->phone_e164 ?? $appointment->appJob?->customer?->phone),
            'email' => $appointment->customer?->email,
            // By text only when there is a conversation to text them in; a job the pro typed in has none.
            'how' => match (true) {
                $appointment->standsInForTheCustomer() => 'app',
                $reach['reachable'] => 'text',
                default => 'none',
            },
            // They texted STOP to the pro's line: nothing the team does reaches them by text.
            'texts_off' => $reach['texts_off'],
        ];
    }

    /** @return array<string, mixed>|null */
    private static function package(Appointment $appointment): ?array
    {
        $package = $appointment->created_by_ai !== true && $appointment->listing_package_id !== null
            ? ListingPackage::query()->find($appointment->listing_package_id)
            : null;

        return $package instanceof ListingPackage ? [
            'id' => $package->id,
            'title' => $package->title,
            'description' => $package->description,
            'price_min' => $package->price_min,
            'price_max' => $package->price_max,
            'price_range' => $package->price_range,
            'time_estimate_hours' => $package->time_estimate_hours,
        ] : null;
    }
}
