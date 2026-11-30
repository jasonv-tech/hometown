<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ActivityEntry;
use App\Models\Company;
use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;

/**
 * Seeds a contractor with a realistic CRM dataset for demos and e2e tests.
 *
 * Usage: php artisan db:seed --class=CrmDemoSeeder
 */
final class CrmDemoSeeder extends Seeder
{
    private const array ACTIVITY_SUMMARIES = [
        'note.created' => 'Note added to customer record.',
        'quote.sent' => 'Quote sent via email.',
        'quote.viewed' => 'Customer viewed the quote.',
        'quote.approved' => 'Quote approved and signed.',
        'appointment.scheduled' => 'Appointment scheduled.',
        'appointment.completed' => 'Job completed successfully.',
        'payment.received' => 'Payment received.',
        'sms.sent' => 'SMS reminder sent.',
        'email.opened' => 'Customer opened follow-up email.',
        'ai.health_score.updated' => 'Health score recalculated by AI.',
        'deal.stage_changed' => 'Deal moved to next stage.',
        'task.completed' => 'Task marked as completed.',
        'customer.created' => 'New customer added to CRM.',
        'lead.captured' => 'New lead captured from website.',
        'lead.qualified' => 'Lead qualified by AI scoring.',
    ];

    private const array ACTIVITY_KINDS = [
        'note.created', 'quote.sent', 'quote.viewed', 'quote.approved',
        'appointment.scheduled', 'appointment.completed', 'payment.received',
        'sms.sent', 'email.opened', 'ai.health_score.updated',
        'deal.stage_changed', 'task.completed', 'customer.created',
        'lead.captured', 'lead.qualified',
    ];

    private const array DEAL_TITLES = [
        'Follow up with customer', 'Send revised quote', 'Schedule site visit',
        'Order materials', 'Confirm appointment time', 'Send invoice',
        'Check permit status', 'Update project photos', 'Call about warranty',
        'Review subcontractor bid', 'Prepare final walkthrough', 'Send review request',
        'Update insurance documents', 'Complete safety checklist', 'File completion report',
    ];

    private ?Company $demoCompany = null;

    private ?User $demoOwner = null;

    /** @var non-empty-list<string> */
    private array $serviceTypes = [
        'Plumbing', 'Electrical', 'HVAC', 'Roofing', 'Painting',
        'Landscaping', 'Carpentry', 'Flooring', 'General Handyman',
        'Pressure Washing', 'Gutter Cleaning', 'Deck Building',
    ];

    /** @var non-empty-list<string> */
    private array $firstNames = [
        'James', 'Mary', 'Robert', 'Patricia', 'John', 'Jennifer', 'Michael', 'Linda',
        'David', 'Elizabeth', 'William', 'Barbara', 'Richard', 'Susan', 'Joseph', 'Jessica',
        'Thomas', 'Sarah', 'Christopher', 'Karen', 'Daniel', 'Lisa', 'Matthew', 'Nancy',
        'Anthony', 'Betty', 'Mark', 'Margaret', 'Donald', 'Sandra', 'Steven', 'Ashley',
        'Andrew', 'Dorothy', 'Paul', 'Kimberly', 'Joshua', 'Emily', 'Kenneth', 'Donna',
        'Kevin', 'Michelle', 'Brian', 'Carol', 'George', 'Amanda', 'Timothy', 'Melissa',
        'Ronald', 'Deborah',
    ];

    /** @var non-empty-list<string> */
    private array $lastNames = [
        'Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller', 'Davis',
        'Rodriguez', 'Martinez', 'Hernandez', 'Lopez', 'Gonzalez', 'Wilson', 'Anderson',
        'Thomas', 'Taylor', 'Moore', 'Jackson', 'Martin', 'Lee', 'Perez', 'Thompson',
        'White', 'Harris', 'Sanchez', 'Clark', 'Ramirez', 'Lewis', 'Robinson',
    ];

    public function run(): void
    {
        $this->setupCompany();
        $customers = $this->seedCustomers(50);
        $this->seedLeads(20);
        $this->seedDeals($customers, 10);
        $this->seedQuotes($customers, 5);
        $this->seedTasks(15);
        $this->seedActivityEntries($customers, 30);

        $this->command->info("CRM demo seeded: 50 customers, 20 leads, 10 deals, 5 quotes, 15 tasks, 30 activity entries for company #{$this->company()->id}");
    }

    private function setupCompany(): void
    {
        $this->demoOwner = User::whereHas('companies')->first()
            ?? User::first()
            ?? throw new RuntimeException('No users found. Run base seeders first.');

        $this->demoCompany = $this->owner()->companies()->first()
            ?? Company::first()
            ?? throw new RuntimeException('No companies found. Run base seeders first.');
    }

    /** @return Collection<int, Customer> */
    private function seedCustomers(int $count): Collection
    {
        $stages = ['lead', 'active', 'customer', 'dormant', 'churned'];
        $sources = ['website', 'referral', 'google', 'yelp', 'facebook', 'instagram', 'direct', 'phone'];
        /** @var Collection<int, Customer> $customers */
        $customers = collect();

        for ($i = 0; $i < $count; $i++) {
            $firstName = $this->pick($this->firstNames);
            $lastName = $this->pick($this->lastNames);

            $customers->push(Customer::create([
                'company_id' => $this->company()->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => strtolower($firstName.'.'.$lastName.$i.'@example.com'),
                'phone_e164' => '+1555'.str_pad((string) mt_rand(1000000, 9999999), 7, '0'),
                'lifecycle_stage' => $stages[array_rand($stages)],
                'source' => $sources[array_rand($sources)],
                'health_score' => mt_rand(20, 100),
                'churn_risk' => round(mt_rand(0, 800) / 1000, 3),
                'lifetime_value_cents' => mt_rand(0, 50000) * 100,
                'first_hired_at' => Date::now()->subDays(mt_rand(30, 365)),
                'last_contact_at' => Date::now()->subDays(mt_rand(0, 60)),
                'last_job_at' => mt_rand(0, 1) !== 0 ? Date::now()->subDays(mt_rand(1, 180)) : null,
                'sms_opt_in' => (bool) mt_rand(0, 1),
                'email_opt_in' => true,
            ]));
        }

        return $customers->values();
    }

    private function seedLeads(int $count): void
    {
        $statuses = ['new', 'qualifying', 'qualified', 'unqualified', 'converted', 'lost'];

        for ($i = 0; $i < $count; $i++) {
            Lead::create([
                'company_id' => $this->company()->id,
                'first_name' => $this->pick($this->firstNames),
                'last_name' => $this->pick($this->lastNames),
                'email' => 'lead'.$i.'@example.com',
                'service_type' => $this->pick($this->serviceTypes),
                'description' => 'Looking for '.strtolower($this->pick($this->serviceTypes)).' services.',
                'zipcode' => (string) mt_rand(10000, 99999),
                'status' => $statuses[array_rand($statuses)],
                'score' => mt_rand(0, 100),
                'source' => ['website', 'referral', 'google', 'phone'][array_rand(['website', 'referral', 'google', 'phone'])],
                'assigned_user_id' => $this->owner()->id,
                'received_at' => Date::now()->subDays(mt_rand(0, 30)),
            ]);
        }
    }

    /** @param Collection<int, Customer> $customers */
    private function seedDeals(Collection $customers, int $count): void
    {
        $stages = ['new', 'contacted', 'estimated', 'proposal_sent', 'won', 'lost', 'stalled'];

        for ($i = 0; $i < $count; $i++) {
            $customer = $customers->random();
            $stage = $stages[array_rand($stages)];
            $valueCents = mt_rand(500, 25000) * 100;

            Deal::create([
                'company_id' => $this->company()->id,
                'customer_id' => $customer->id,
                'title' => $this->pick($this->serviceTypes).' — '.$customer->first_name.' '.$customer->last_name,
                'description' => 'Service project for '.$customer->full_name,
                'stage' => $stage,
                'stage_changed_at' => Date::now()->subDays(mt_rand(0, 14)),
                'expected_close_at' => Date::now()->addDays(mt_rand(7, 60)),
                'value_cents' => $valueCents,
                'probability' => match ($stage) {
                    'new' => 0.10,
                    'contacted' => 0.25,
                    'estimated' => 0.50,
                    'proposal_sent' => 0.70,
                    'won' => 1.00,
                    'lost' => 0.00,
                    default => 0.15,
                },
                'weighted_value_cents' => (int) round($valueCents * match ($stage) {
                    'won' => 1.00,
                    'lost' => 0.00,
                    'proposal_sent' => 0.70,
                    'estimated' => 0.50,
                    default => 0.25,
                }),
                'owner_user_id' => $this->owner()->id,
                'lost_reason' => $stage === 'lost' ? ['Price too high', 'Went with competitor', 'Project cancelled', 'No response'][array_rand(['Price too high', 'Went with competitor', 'Project cancelled', 'No response'])] : null,
            ]);
        }
    }

    /** @param Collection<int, Customer> $customers */
    private function seedQuotes(Collection $customers, int $count): void
    {
        $statuses = ['draft', 'sent', 'viewed', 'approved', 'declined'];

        for ($i = 0; $i < $count; $i++) {
            $this->demoQuote($customers, $statuses);
        }
    }

    /**
     * One quote for a random customer at a random stage.
     *
     * @param  Collection<int, Customer>  $customers
     * @param  array{'draft', 'sent', 'viewed', 'approved', 'declined'}  $statuses
     */
    private function demoQuote(Collection $customers, array $statuses): void
    {
        $customer = $customers->random();
        $status = $statuses[array_rand($statuses)];
        $subtotal = mt_rand(1000, 15000) * 100;
        $taxRate = 0.0825;
        $taxCents = (int) round($subtotal * $taxRate);

        Quote::create([
            'company_id' => $this->company()->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'currency' => 'USD',
            'subtotal_cents' => $subtotal,
            'discount_cents' => mt_rand(0, 1) !== 0 ? mt_rand(500, 2000) : 0,
            'tax_cents' => $taxCents,
            'total_cents' => $subtotal + $taxCents,
            'deposit_cents' => (int) round($subtotal * 0.25),
            'tax_rate' => $taxRate,
            'valid_until' => Date::now()->addDays(30),
            'terms' => 'Payment due upon completion. Deposit required to confirm booking.',
            'approval_token' => Str::random(64),
            'created_by_user_id' => $this->owner()->id,
            'sent_at' => in_array($status, ['sent', 'viewed', 'approved', 'declined'], true) ? Date::now()->subDays(mt_rand(1, 14)) : null,
            'first_viewed_at' => in_array($status, ['viewed', 'approved', 'declined'], true) ? Date::now()->subDays(mt_rand(0, 10)) : null,
            'approved_at' => $status === 'approved' ? Date::now()->subDays(mt_rand(0, 5)) : null,
            'declined_at' => $status === 'declined' ? Date::now()->subDays(mt_rand(0, 5)) : null,
        ]);
    }

    private function seedTasks(int $count): void
    {
        $priorities = ['low', 'normal', 'high', 'urgent'];

        for ($i = 0; $i < $count; $i++) {
            $dueOffset = mt_rand(-5, 14);
            $isCompleted = $dueOffset < -2 && (mt_rand(0, 1) !== 0);

            CrmTask::create([
                'company_id' => $this->company()->id,
                'title' => self::DEAL_TITLES[$i % count(self::DEAL_TITLES)],
                'description' => 'Auto-generated task for CRM demo.',
                'assignee_user_id' => $this->owner()->id,
                'creator_user_id' => $this->owner()->id,
                'due_at' => Date::now()->addDays($dueOffset),
                'completed_at' => $isCompleted ? Date::now()->subDays(mt_rand(0, 3)) : null,
                'priority' => $priorities[array_rand($priorities)],
            ]);
        }
    }

    /** @param Collection<int, Customer> $customers */
    private function seedActivityEntries(Collection $customers, int $count): void
    {

        $actorTypes = ['user', 'system', 'ai'];

        for ($i = 0; $i < $count; $i++) {
            $customer = $customers->random();
            $kind = self::ACTIVITY_KINDS[array_rand(self::ACTIVITY_KINDS)];
            $actorType = str_starts_with($kind, 'ai.') ? 'ai' : $actorTypes[array_rand($actorTypes)];

            ActivityEntry::create([
                'company_id' => $this->company()->id,
                'subject_type' => Customer::class,
                'subject_id' => $customer->id,
                'actor_user_id' => $actorType === 'user' ? $this->owner()->id : null,
                'actor_type' => $actorType,
                'kind' => $kind,
                'summary' => self::ACTIVITY_SUMMARIES[$kind],
                'payload' => $actorType === 'ai' ? ['prompt_version' => 'v1.0', 'confidence' => round(mt_rand(70, 99) / 100, 2), 'explanation' => 'AI-driven decision.'] : null,
                'occurred_at' => Date::now()->subHours(mt_rand(1, 720)),
            ]);
        }
    }

    private function owner(): User
    {
        return $this->demoOwner ?? throw new LogicException('The demo owner is found before anything else.');
    }

    private function company(): Company
    {
        return $this->demoCompany ?? throw new LogicException('The demo business is found before anything else.');
    }

    /** @param  non-empty-list<string>  $from */
    private function pick(array $from): string
    {
        return $from[array_rand($from)];
    }
}
