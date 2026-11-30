<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\Appointment;
use App\Models\ClientInvite;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/** The demo book as the screenshots show it: each job on a quarter hour and each customer where their jobs are. */
trait TidiesTheDemoForScreens
{
    /** Each job with what it costs around here, low and high. */
    private const array DEMO_JOBS = [
        'Ceiling fan installation' => [150, 350], 'Gutter cleaning' => [120, 260], 'Water heater replacement' => [950, 1800],
        'Fence repair' => [250, 900], 'Faucet repair' => [120, 280], 'Drywall patch' => [150, 450],
        'Deck staining' => [450, 1200], 'Pressure washing' => [180, 420], 'Garbage disposal replacement' => [220, 450],
        'Door lock change' => [90, 220], 'Toilet repair' => [110, 320], 'Light fixture installation' => [120, 300],
    ];

    /** Past jobs moved to the last working days to stay open, at most two. */
    private int $leftToClose = 0;

    /** Whether a job is already under way today; there is one at most. */
    private bool $underWay = false;

    /** @var list<string> the hours already booked, "Y-m-d H": the product never books two jobs at once */
    private array $taken = [];

    /**
     * The demo business as a real one reads on the screens the site shows: past jobs done, with two left to close;
     * jobs in working hours, each named and for a named customer; one invite out. The generators spread statuses at
     * random, which a real day never is.
     */
    private function tidyForScreens(): void
    {
        $customers = Customer::where('company_id', $this->company()->id)->whereNotNull('first_name')->orderBy('id')->get();
        $today = Date::now(Timezone::BUSINESS)->startOfDay();
        $this->leftToClose = 0;
        $this->underWay = false;
        $this->taken = [];

        $jobs = Appointment::where('company_id', $this->company()->id)->orderBy('scheduled_at')->get()->values();
        foreach (array_values($jobs->all()) as $i => $job) {
            $customer = $customers->isEmpty() ? null : $customers->get($i % $customers->count());
            $this->tidyJob($job, $i, $customer, $today);
        }

        $this->customersFollowTheirJobs($customers);

        // Invoices are made out to the customer's account, as the portal makes them, not to the pro.
        $accounts = User::where('email', 'like', 'demo_customer_%@demo.wf')->orderBy('id')->pluck('id');
        if ($accounts->isNotEmpty()) {
            Invoice::where('company_id', $this->company()->id)->orderBy('id')->get()
                ->each(fn (Invoice $invoice, int $i): bool => $invoice->forceFill(['user_id' => $accounts[$i % $accounts->count()]])->saveQuietly());
        }

        // Leads that came in over the last two weeks, not all this second.
        Lead::where('company_id', $this->company()->id)->orderBy('id')->get()
            ->each(fn (Lead $lead, int $i): bool => $lead->forceFill(['created_at' => Date::now()->subDays($i % 14)->subHours($i % 7)])->saveQuietly());

        // Working hours, Monday to Friday, as a pro sets them on the calendar.
        ProviderAvailability::updateOrCreate(
            ['company_id' => $this->company()->id, 'listing_id' => null, 'date' => null, 'is_generated' => true],
            ['work_days' => [1, 2, 3, 4, 5], 'slots' => [['start' => '08:00', 'end' => '17:00']], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true],
        );

        if ($customers->isNotEmpty() && ! ClientInvite::where('company_id', $this->company()->id)->exists()) {
            // Its token and code written here: seeding runs without the model's events, which make them.
            ClientInvite::create([
                'token' => Str::random(64),
                'short_code' => strtoupper(Str::random(10)),
                'company_id' => $this->company()->id,
                'inviter_user_id' => $this->user()->id,
                'email' => $customers->first()->email,
                'first_name' => $customers->first()->first_name,
                'expires_at' => now()->addDays(30),
            ]);
        }
    }

    /** One job on its slot, named, priced and given the status its day says; quietly, as a demo tells nobody. */
    /** @param  int<0, max>  $i */
    private function tidyJob(Appointment $job, int $i, ?Customer $customer, Carbon $today): void
    {
        $at = ($job->scheduled_at ?? $today->copy()->addDays(3))->copy()->setTimezone(Timezone::BUSINESS);
        $open = in_array($job->status, ['scheduled', 'rescheduled', 'on_route', 'arrived', 'in_progress'], true);
        // Two past jobs are still to close, from the last working days: an older one closes itself.
        $stillToClose = $open && $at->lt($today) && $this->leftToClose < 2;
        if ($stillToClose) {
            $at = $today->copy()->subDays(++$this->leftToClose)->setTime($at->hour, $at->minute);
            while ($at->isWeekend()) {
                $at->subDay();
            }
        }

        $at = $this->freeSlot($at, $i, $today);
        $titles = array_keys(self::DEMO_JOBS);
        $title = $titles[$i % count($titles)];
        [$low, $high] = self::DEMO_JOBS[$title];
        $status = $this->statusOn($job, $at, $today, $open, $stillToClose);

        $job->forceFill([
            'status' => $status,
            'scheduled_at' => $at->copy()->utc(),
            'service_title' => $title,
            // Filed under the pro, the job names the customer's record.
            'user_id' => $this->user()->id,
            'customer_id' => $customer?->id,
            'contact_phone' => $customer->phone_e164 ?? $job->contact_phone,
            'price' => $low + intdiv(($i * 97) % max(1, $high - $low), 5) * 5,
            'rating' => $status === 'completed' ? $job->rating : null,
        ])->saveQuietly();
    }

    /** In working hours, on the quarter hour (the pictures read "2:21 PM"), Monday to Friday, and not on a taken hour. */
    /** @param  int<0, max>  $i */
    private function freeSlot(Carbon $at, int $i, Carbon $today): Carbon
    {
        if ($at->hour < 8 || $at->hour > 16) {
            $at->setTime(8 + $i % 9, [0, 15, 30, 45][$i % 4]);
        }

        $at->setTime($at->hour, intdiv($at->minute, 15) * 15);
        // Today's jobs stay where they are.
        while ($at->isWeekend() && ! $at->isSameDay($today)) {
            $at->addDay();
        }

        while (in_array($at->format('Y-m-d H'), $this->taken, true) || in_array($at->copy()->addMinutes(45)->format('Y-m-d H'), $this->taken, true)) {
            $at->addMinutes(90);
            if ($at->hour > 16) {
                $at->addDay()->setTime(8, 0);
                self::toAWeekday($at);
            }
        }

        $this->taken[] = $at->format('Y-m-d H');

        return $at;
    }

    private static function toAWeekday(Carbon $at): void
    {
        while ($at->isWeekend()) {
            $at->addDay();
        }
    }

    private function statusOn(Appointment $job, Carbon $at, Carbon $today, bool $open, bool $stillToClose): string
    {
        $underWayNow = $open && ! $this->underWay && $at->isSameDay($today);
        $status = match (true) {
            in_array($job->status, ['cancelled', 'declined'], true) => $job->status,
            $at->lt($today) => $stillToClose ? 'scheduled' : 'completed',
            $at->gte($today->copy()->addDay()) => 'scheduled',
            $underWayNow => 'in_progress',
            default => $at->lt(Date::now(Timezone::BUSINESS)) ? 'completed' : 'scheduled',
        };
        $this->underWay = $this->underWay || $status === 'in_progress';

        return $status;
    }
}
