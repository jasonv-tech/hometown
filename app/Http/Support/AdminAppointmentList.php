<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\Appointment;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

/** The team's list of appointments: the filters it reads, the cards above it and each row. */
final class AdminAppointmentList
{
    /** @return Builder<Appointment> */
    public static function query(Request $request): Builder
    {
        $query = Appointment::query()
            ->select([
                'id', 'status', 'scheduled_at', 'price', 'price_min', 'price_max', 'price_range', 'user_id', 'company_id',
                'listing_id', 'created_by_ai', 'service_title', 'customer_id', 'contact_phone', 'source',
            ])
            ->with([
                'user:id,first_name,last_name,email,phone',
                'customer:id,first_name,last_name,phone_e164',
                'listing:id,title',
                'company:id,name,is_admin,owner_id',
                'company.owner:id,email',
                // The pro's own record of a customer booked from the app: customerLabel() reads it for each row.
                'appJob.customer',
            ]);
        if (! $request->boolean('include_tests')) {
            $query->excludeQa();
        }

        $search = trim($request->string('q')->toString());
        if ($search !== '') {
            self::search($query, $search);
        }

        $status = $request->string('status')->toString();
        if ($status !== '') {
            $query->where('status', $status);
        }

        // Days where the business is, from the first morning to the last night.
        $from = self::day($request->string('date_from')->toString(), false);
        if ($from instanceof CarbonImmutable) {
            $query->where('scheduled_at', '>=', $from);
        }

        $to = self::day($request->string('date_to')->toString(), true);
        if ($to instanceof CarbonImmutable) {
            $query->where('scheduled_at', '<=', $to);
        }

        return $query;
    }

    /**
     * Every appointment the filters match, not the 25 on the page, by the home page's rule: a job called off is not
     * one of today's or this week's.
     *
     * @param  Builder<Appointment>  $query
     * @return array{today: int, week: int, completed: int, cancelled: int}
     */
    public static function counts(Builder $query): array
    {
        $today = Date::now(Timezone::BUSINESS);
        $held = static fn (): QueryBuilder => (clone $query)->whereNotIn('status', ['cancelled', 'declined']);

        return [
            'today' => $held()->whereBetween('scheduled_at', [$today->copy()->startOfDay()->utc(), $today->copy()->endOfDay()->utc()])->count(),
            'week' => $held()->whereBetween('scheduled_at', [$today->copy()->startOfWeek()->utc(), $today->copy()->endOfWeek()->utc()])->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'cancelled' => (clone $query)->whereIn('status', ['cancelled', 'declined'])->count(),
        ];
    }

    /**
     * Each row with whether it is a test, who the customer is and whether they texted STOP to the pro's line.
     *
     * @param  list<Appointment>  $appointments
     * @return list<array<string, mixed>>
     */
    public static function rows(array $appointments): array
    {
        $reach = resolve(AppointmentNotifier::class)->reach($appointments);

        return array_map(static fn (Appointment $job): array => [
            ...$job->toArray(),
            'is_test' => $job->isQaTest(),
            // A job booked by text is filed under the pro: its customer is the CRM record, not the account on the row.
            'customer_name' => $job->customerLabel(),
            'texts_off' => $reach[$job->id]['texts_off'] ?? false,
        ], $appointments);
    }

    /** @param  Builder<Appointment>  $query */
    private static function search(Builder $query, string $search): void
    {
        $like = "%{$search}%";
        // A number is looked up by its digits when there are enough to mean one: "%%" matched every customer with a phone.
        $digits = Typed::string(preg_replace('/\D/', '', $search));
        $query->where(static function (QueryBuilder $match) use ($search, $like, $digits): void {
            if (ctype_digit(ltrim($search, '#'))) {
                $match->where('id', Typed::int(ltrim($search, '#')));
            }

            $match->orWhere('service_title', 'like', $like)
                ->orWhereHas('user', static fn (QueryBuilder $user): QueryBuilder => $user->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like))
                // A customer who booked by text is on the pro's customer record.
                ->orWhereHas('customer', static fn (QueryBuilder $customer): QueryBuilder => $customer->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                    ->when(strlen($digits) >= 3, static fn (QueryBuilder $phone): QueryBuilder => $phone->orWhere('phone_e164', 'like', "%{$digits}%")))
                ->orWhereHas('listing', static fn (QueryBuilder $listing): QueryBuilder => $listing->where('title', 'like', $like));
        });
    }

    private static function day(string $date, bool $end): ?CarbonImmutable
    {
        if ($date === '') {
            return null;
        }

        try {
            $day = CarbonImmutable::parse($date, Timezone::BUSINESS);
        } catch (InvalidFormatException) {
            return null;
        }

        return ($end ? $day->endOfDay() : $day->startOfDay())->utc();
    }
}
