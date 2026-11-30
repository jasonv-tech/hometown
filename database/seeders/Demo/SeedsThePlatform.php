<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Appointment;
use App\Models\CallIntakeEvent;
use App\Models\Company;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/** What the admin panel shows across the platform: tickets, calls, pending contractors and payments. */
trait SeedsThePlatform
{
    private const array CALL_EVENT_TYPES = [
        CallIntakeEvent::TYPE_COMMIT,
        CallIntakeEvent::TYPE_COMMIT,
        CallIntakeEvent::TYPE_COMMIT,
        CallIntakeEvent::TYPE_LOOKUP,
        CallIntakeEvent::TYPE_QUOTE,
        CallIntakeEvent::TYPE_VALIDATE_SLOT,
        CallIntakeEvent::TYPE_COPILOT_QUERY,
        CallIntakeEvent::TYPE_DRAFT_SAVE,
    ];

    private const array TICKET_MESSAGES = [
        'I have been trying to resolve this issue for days now. Please help.',
        'This happened after the latest update. Everything was working fine before.',
        'I need this resolved urgently as it is affecting my business operations.',
        'Please look into this as soon as possible. Thank you.',
        'I already tried the troubleshooting steps in the help center but nothing worked.',
        'My customers are complaining about this. Please prioritize.',
        'This is the second time I am reporting this issue.',
        'Can someone from the technical team look at this?',
        'I have attached screenshots showing the problem.',
        'This needs immediate attention. It is costing me money.',
        'Is there a workaround I can use in the meantime?',
        'I would appreciate a quick response on this matter.',
    ];

    private const array TICKET_SUBJECTS = [
        '[DEMO] Cannot access my account after password reset',
        '[DEMO] Invoice not reflecting correct discount',
        '[DEMO] Appointment was cancelled without notice',
        '[DEMO] Contractor did not show up at scheduled time',
        '[DEMO] Payment was charged twice for same service',
        '[DEMO] How do I update my business profile?',
        '[DEMO] Request to merge duplicate customer records',
        '[DEMO] Mobile app crashes when viewing appointments',
        '[DEMO] Need to change my service area coverage',
        '[DEMO] Customer review seems fraudulent',
        '[DEMO] Cannot download PDF of my invoice',
        '[DEMO] Scheduling conflict not detected by system',
    ];

    private function seedSupportTickets(int $count): void
    {
        $priorities = ['low', 'medium', 'high'];
        $statuses = ['open', 'open', 'open', 'in_progress', 'in_progress', 'in_progress', 'resolved', 'resolved', 'closed', 'closed', 'closed', 'closed'];

        // Get or create some users to act as ticket creators
        $users = User::where('is_contractor', true)->where('is_active', true)->inRandomOrder()->limit(8)->get();
        if ($users->isEmpty()) {
            $users = collect([$this->user()]);
        }

        $adminUser = User::whereIn('role', ['admin', 'super_admin'])->first();

        // No ticket emails or notices for demo data. withoutEvents gives the events back after;
        // unsetting the dispatcher turned every model's events off for the rest of the run, and a
        // second run numbered no quotes.
        SupportTicket::withoutEvents(function () use ($count, $statuses, $priorities, $users, $adminUser): void {
            for ($i = 0; $i < $count; $i++) {
                $this->demoTicket($i, $statuses[$i % count($statuses)], $priorities[array_rand($priorities)], $users->random(), $adminUser);
            }
        });

        $this->command->info("Seeded {$count} support tickets with messages.");
    }

    /**
     * One ticket in the given state, with its thread.
     *
     * @param  int<0, max>  $i
     */
    private function demoTicket(int $i, string $status, string $priority, User $creator, ?User $adminUser): void
    {
        $daysAgo = mt_rand(0, 30);

        $ticket = SupportTicket::forceCreate([
            'user_id' => $creator->id,
            'subject' => self::TICKET_SUBJECTS[$i % count(self::TICKET_SUBJECTS)],
            'message' => self::TICKET_MESSAGES[$i % count(self::TICKET_MESSAGES)],
            'priority' => $priority,
            'status' => $status,
            'assigned_to' => in_array($status, ['in_progress', 'resolved'], true) && ($adminUser instanceof User) ? $adminUser->id : null,
            'closed_by' => $status === 'closed' && ($adminUser instanceof User) ? $adminUser->id : null,
            'closed_at' => $status === 'closed' ? Date::now()->subDays(max(0, $daysAgo - 2)) : null,
            'created_at' => Date::now()->subDays($daysAgo),
            'updated_at' => Date::now()->subDays(max(0, $daysAgo - 1)),
        ]);

        $this->ticketThread($ticket, $creator, $adminUser, self::TICKET_MESSAGES[$i % count(self::TICKET_MESSAGES)], $daysAgo);
    }

    /** A ticket past open has the customer's message and the team's answer; a resolved one also says it was fixed. */
    private function ticketThread(SupportTicket $ticket, User $creator, ?User $adminUser, string $message, int $daysAgo): void
    {
        if (! in_array($ticket->status, ['in_progress', 'resolved', 'closed'], true)) {
            return;
        }

        SupportMessage::forceCreate([
            'ticket_id' => $ticket->id,
            'user_id' => $creator->id,
            'message' => $message,
            'is_from_support' => false,
            'created_at' => Date::now()->subDays($daysAgo),
        ]);

        if ($adminUser instanceof User) {
            SupportMessage::forceCreate([
                'ticket_id' => $ticket->id,
                'user_id' => $adminUser->id,
                'message' => 'Thank you for reaching out. We are looking into this and will get back to you shortly. In the meantime, please ensure you are using the latest version of the application.',
                'is_from_support' => true,
                'created_at' => Date::now()->subDays(max(0, $daysAgo - 1)),
            ]);
        }

        if ($ticket->status === 'resolved' && $adminUser instanceof User) {
            SupportMessage::forceCreate([
                'ticket_id' => $ticket->id,
                'user_id' => $adminUser->id,
                'message' => 'This issue has been resolved. The fix has been deployed. Please let us know if you experience any further issues.',
                'is_from_support' => true,
                'created_at' => Date::now()->subDays(max(0, $daysAgo - 2)),
            ]);
        }
    }

    private function seedCallIntakeEvents(int $count): void
    {

        $draftStatuses = ['draft', 'committed', 'committed', 'committed', 'discarded'];
        $draftIds = collect();

        // Create call drafts first
        for ($i = 0; $i < (int) ceil($count / 2); $i++) {
            $fn = $this->pick($this->firstNames);
            $ln = $this->pick($this->lastNames);
            $draft = DB::table('call_drafts')->insertGetId([
                'rep_user_id' => $this->user()->id,
                'status' => $draftStatuses[array_rand($draftStatuses)],
                'idempotency_key' => Str::uuid()->toString(),
                'phone_e164' => $this->fictionalPhone(mt_rand(1, 99), '228'),
                'zipcode' => (string) mt_rand(70000, 79999),
                'service_type' => $this->pick($this->serviceTypes),
                'description' => 'Caller needs help with '.strtolower($this->pick($this->serviceTypes)),
                'contact_name' => "{$fn} {$ln}",
                'contact_email' => strtolower("{$fn}.{$ln}@example.com"),
                'created_at' => Date::now()->subDays(mt_rand(0, 10)),
                'updated_at' => Date::now()->subDays(mt_rand(0, 5)),
            ]);
            $draftIds->push($draft);
        }

        for ($i = 0; $i < $count; $i++) {
            $daysAgo = mt_rand(0, 10);
            $eventType = self::CALL_EVENT_TYPES[array_rand(self::CALL_EVENT_TYPES)];

            CallIntakeEvent::forceCreate([
                'call_draft_id' => $draftIds->random(),
                'rep_user_id' => $this->user()->id,
                'event_type' => $eventType,
                'payload' => [
                    'service' => $this->pick($this->serviceTypes),
                    'caller_name' => $this->pick($this->firstNames).' '.$this->pick($this->lastNames),
                    'zipcode' => (string) mt_rand(70000, 79999),
                ],
                'duration_ms' => mt_rand(500, 15000),
                'created_at' => Date::now()->subDays($daysAgo)->subHours(mt_rand(0, 12)),
            ]);
        }

        $this->command->info("Seeded {$draftIds->count()} call drafts + {$count} call intake events.");
    }

    private function seedPendingContractors(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $fn = $this->pick($this->firstNames);
            $ln = $this->pick($this->lastNames);

            User::firstOrCreate(
                ['email' => "pending_contractor_{$i}@demo.wf"],
                [
                    'first_name' => $fn,
                    'last_name' => $ln,
                    'password' => bcrypt('demo1234'),
                    'is_contractor' => true,
                    'contractor_status' => 'pending',
                    'is_active' => true,
                    'portal_v2_enabled' => true,
                    'created_at' => Date::now()->subDays(mt_rand(1, 14)),
                ],
            );
        }

        $this->command->info("Seeded {$count} pending contractors.");
    }

    /**
     * Platform-wide appointments spread over the last 30 days so admin charts
     * (revenue by day, intake vs bookings, status breakdown) have variety.
     */
    private function seedPlatformWideAppointments(int $count): void
    {
        $companies = Company::where('is_active', true)
            ->whereNotNull('owner_id')
            ->inRandomOrder()
            ->limit(15)
            ->get();

        if ($companies->isEmpty()) {
            $this->command->warn('No companies found for platform-wide seeding.');

            return;
        }

        $statuses = array_merge(
            array_fill(0, 6, 'scheduled'),
            array_fill(0, 2, 'on_route'),
            array_fill(0, 1, 'arrived'),
            array_fill(0, 3, 'in_progress'),
            array_fill(0, 15, 'completed'),
            array_fill(0, 2, 'cancelled'),
            array_fill(0, 1, 'rescheduled'),
        );

        $created = 0;
        for ($i = 0; $i < $count; $i++) {
            $created += $this->platformAppointment($companies->random(), $statuses[array_rand($statuses)], $i) ? 1 : 0;
        }

        $this->command->info("Seeded {$created} platform-wide appointments across {$companies->count()} companies.");
    }

    /** Spread across the last six months for deep history: the first twenty within two days, the rest older. */
    private static function platformDaysAgo(int $i): int
    {
        return match (true) {
            $i < 20 => mt_rand(0, 2),
            $i < 60 => mt_rand(3, 7),
            $i < 120 => mt_rand(8, 14),
            $i < 180 => mt_rand(15, 30),
            $i < 260 => mt_rand(31, 60),
            $i < 340 => mt_rand(61, 120),
            default => mt_rand(121, 180),
        };
    }

    /** One job at a random listing of the company, for a random customer who is not a fake pro. False with no listing. */
    private function platformAppointment(Company $company, string $status, int $i): bool
    {
        $listing = Listing::where('company_id', $company->id)->inRandomOrder()->first();
        if (($listing === null)) {
            return false;
        }

        $user = User::where('is_contractor', false)->where('email', 'not like', 'fake_contractor_%')->inRandomOrder()->first() ?? $this->user();
        $scheduledAt = Date::now()->subDays(self::platformDaysAgo($i))->setHour(mt_rand(8, 18))->setMinute(mt_rand(0, 3) * 15);

        Appointment::forceCreate([
            'listing_id' => $listing->id,
            'user_id' => $user->id,
            'company_id' => $company->id,
            'price' => mt_rand(80, 550),
            'details' => 'Platform appointment — '.$listing->title,
            'ordered_at' => $scheduledAt->copy()->subDays(mt_rand(1, 5)),
            'scheduled_at' => $scheduledAt,
            'contact_phone' => $this->fictionalPhone(mt_rand(51, 99), '662'),
            'time_estimate_minutes' => [60, 90, 120][mt_rand(0, 2)],
            'status' => $status,
            'rating' => $status === 'completed' ? mt_rand(3, 5) : null,
            'accepted_at' => in_array($status, ['on_route', 'arrived', 'in_progress', 'completed'], true)
                ? $scheduledAt->copy()->subDays(mt_rand(0, 2))
                : null,
            'updated_at' => $scheduledAt,
            'created_at' => $scheduledAt->copy()->subDays(mt_rand(1, 5)),
        ]);

        return true;
    }

    /**
     * Historical succeeded payments spread across the last 6 months so
     * revenue charts have trendlines for deeper time ranges (90d, YTD, etc.)
     */
    private function seedHistoricalPayments(int $count): void
    {
        $companies = Company::where('is_active', true)->inRandomOrder()->limit(10)->get();
        if ($companies->isEmpty()) {
            return;
        }

        $created = 0;
        for ($i = 0; $i < $count; $i++) {
            $company = $companies->random();
            $daysAgo = match (true) {
                $i < 30 => mt_rand(0, 7),
                $i < 70 => mt_rand(8, 30),
                $i < 110 => mt_rand(31, 90),
                default => mt_rand(91, 180),
            };
            $processedAt = Date::now()->subDays($daysAgo)->setTime(mt_rand(9, 19), mt_rand(0, 3) * 15);

            Payment::forceCreate([
                'company_id' => $company->id,
                'customer_id' => null,
                'invoice_id' => null,
                'appointment_id' => null,
                'provider' => ['stripe', 'cash', 'check'][mt_rand(0, 2)],
                'provider_payment_id' => 'pi_hist_'.Str::random(16),
                'amount_cents' => mt_rand(5000, 80000),
                'currency' => 'USD',
                'status' => PaymentStatus::Succeeded,
                'payment_type' => PaymentType::Final,
                'method_brand' => 'visa',
                'method_last4' => (string) mt_rand(1000, 9999),
                'processed_at' => $processedAt,
                'created_at' => $processedAt,
                'updated_at' => $processedAt,
            ]);
            $created++;
        }

        $this->command->info("Seeded {$created} historical payments across {$companies->count()} companies.");
    }
}
