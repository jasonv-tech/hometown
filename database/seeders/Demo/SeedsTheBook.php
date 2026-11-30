<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Listing;
use App\Models\ListingPackage;
use App\Models\Quote;
use App\Models\QuoteItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/** The demo business's listings, customers, leads, deals and quotes. */
trait SeedsTheBook
{
    private const array QUOTE_SERVICES = [
        ['title' => 'Professional Plumbing', 'price' => 95.00, 'desc' => 'Full plumbing services including repairs, installations, and emergency calls.'],
        ['title' => 'Electrical Services', 'price' => 120.00, 'desc' => 'Licensed electrical work — panel upgrades, wiring, outlets, lighting.'],
        ['title' => 'HVAC Maintenance & Repair', 'price' => 150.00, 'desc' => 'Heating and cooling system maintenance, repair, and installation.'],
        ['title' => 'General Handyman', 'price' => 75.00, 'desc' => 'All-purpose handyman services for your home or business.'],
    ];

    /**
     * @return Collection<int, Listing>
     */
    private function seedListings(): Collection
    {

        /** @var Collection<int, Listing> $listings */
        $listings = collect();

        foreach (self::QUOTE_SERVICES as $svc) {
            $listing = Listing::firstOrCreate(
                ['company_id' => $this->company()->id, 'title' => $svc['title']],
                [
                    'description' => $svc['desc'],
                    'price' => $svc['price'],
                    'rating' => round(mt_rand(40, 50) / 10, 1),
                    'upvotes' => mt_rand(10, 120),
                    'downvotes' => mt_rand(0, 5),
                    'is_sponsored' => false,
                ],
            );

            $packageTitles = ['Basic', 'Standard', 'Premium'];
            $multipliers = [1.0, 1.6, 2.4];
            foreach ($packageTitles as $idx => $pkgTitle) {
                ListingPackage::firstOrCreate(
                    ['listing_id' => $listing->id, 'title' => $pkgTitle],
                    [
                        'description' => $pkgTitle.' package for '.$svc['title'],
                        'price' => round($svc['price'] * $multipliers[$idx], 2),
                        'time_estimate_hours' => $idx + 1,
                        'order' => $idx,
                    ],
                );
            }

            $listings->push($listing);
        }

        return $listings->values();
    }

    /**
     * @return Collection<int, Customer>
     */
    private function seedCustomers(int $count): Collection
    {
        $stages = ['lead', 'active', 'customer', 'dormant', 'churned'];
        $sources = ['website', 'referral', 'google', 'yelp', 'facebook', 'instagram', 'direct', 'phone'];
        /** @var Collection<int, Customer> $customers */
        $customers = collect();
        // One person per name, so each has the address a person would: jane.porter@example.com.
        $names = collect($this->firstNames)->crossJoin($this->lastNames)->shuffle()->take($count)->values();

        for ($i = 0; $i < $count; $i++) {
            $name = $names[$i] ?? [];
            $fn = $name[0] ?? 'Jane';
            $ln = $name[1] ?? 'Porter';

            $customers->push(Customer::create([
                'company_id' => $this->company()->id,
                'first_name' => $fn,
                'last_name' => $ln,
                'email' => strtolower("{$fn}.{$ln}@example.com"),
                'phone_e164' => $this->fictionalPhone($i + 1),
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

    /**
     * Each customer's stage and job dates as their jobs have them, as the app keeps them (AppointmentObserver). Picked
     * at random, the picture of the customers on the home page said "Not booked yet" beside $1,550 of work done for the
     * same person.
     *
     * @param  Collection<int, Customer>  $customers
     */
    private function customersFollowTheirJobs(Collection $customers): void
    {
        foreach ($customers as $customer) {
            $jobs = Appointment::where('customer_id', $customer->id)->get(['status', 'scheduled_at']);
            $done = $jobs->where('status', 'completed');
            $lastDone = $done->max('scheduled_at');

            $stage = match (true) {
                $jobs->contains(fn (Appointment $job): bool => in_array($job->status, [...Appointment::BOOKED, ...Appointment::UNDER_WAY], true)) => 'active',
                $done->isNotEmpty() => $lastDone < Date::now()->subDays(120) ? 'dormant' : 'customer',
                // No job: someone who has not booked yet, or who was lost before booking.
                default => $customer->lifecycle_stage->value === 'churned' ? 'churned' : 'lead',
            };

            $customer->forceFill([
                'lifecycle_stage' => $stage,
                'first_hired_at' => $done->min('scheduled_at'),
                'last_job_at' => $lastDone,
            ])->saveQuietly();
        }
    }

    private function seedLeads(int $count): void
    {
        $statuses = ['new', 'qualifying', 'qualified', 'unqualified', 'converted', 'lost'];

        for ($i = 0; $i < $count; $i++) {
            Lead::create([
                'company_id' => $this->company()->id,
                'first_name' => $this->pick($this->firstNames),
                'last_name' => $this->pick($this->lastNames),
                'email' => "lead_demo_{$i}@example.com",
                'service_type' => $this->pick($this->serviceTypes),
                'description' => 'Looking for '.strtolower($this->pick($this->serviceTypes)).' services.',
                'zipcode' => (string) mt_rand(10000, 99999),
                'status' => $statuses[array_rand($statuses)],
                'score' => mt_rand(0, 100),
                'source' => ['website', 'referral', 'google', 'phone'][mt_rand(0, 3)],
                'assigned_user_id' => $this->user()->id,
                'received_at' => Date::now()->subDays(mt_rand(0, 30)),
            ]);
        }
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @return Collection<int, Deal>
     */
    private function seedDeals(Collection $customers, int $count): Collection
    {
        $stages = ['new', 'contacted', 'estimated', 'proposal_sent', 'won', 'lost', 'stalled'];
        /** @var Collection<int, Deal> $deals */
        $deals = collect();

        for ($i = 0; $i < $count; $i++) {
            $customer = $customers->random();
            $stage = $stages[array_rand($stages)];
            $valueCents = mt_rand(500, 25000) * 100;
            $prob = match ($stage) {
                'new' => 0.10, 'contacted' => 0.25, 'estimated' => 0.50,
                'proposal_sent' => 0.70, 'won' => 1.00, 'lost' => 0.00,
                default => 0.15,
            };

            // Spread deals: some resolved this week, some this month, some older
            $dealDaysAgo = match (true) {
                // this week
                $i < 3 => mt_rand(0, 3),
                // this month
                $i < 8 => mt_rand(4, 25),
                // last month
                $i < 13 => mt_rand(30, 60),
                // older
                default => mt_rand(60, 120),
            };

            $deals->push(Deal::create([
                'company_id' => $this->company()->id,
                'customer_id' => $customer->id,
                'title' => $this->pick($this->serviceTypes).' for '.$customer->first_name.' '.$customer->last_name,
                'description' => 'Service project for '.$customer->first_name.' '.$customer->last_name,
                'stage' => $stage,
                'stage_changed_at' => Date::now()->subDays($dealDaysAgo),
                'expected_close_at' => Date::now()->addDays(mt_rand(7, 60)),
                'value_cents' => $valueCents,
                'probability' => $prob,
                'weighted_value_cents' => (int) round($valueCents * $prob),
                'owner_user_id' => $this->user()->id,
                'lost_reason' => $stage === 'lost'
                    ? ['Price too high', 'Went with competitor', 'Project cancelled', 'No response'][mt_rand(0, 3)]
                    : null,
                'updated_at' => Date::now()->subDays($dealDaysAgo),
            ]));
        }

        return $deals->values();
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Listing>  $listings
     * @return Collection<int, Quote>
     */
    private function seedQuotes(Collection $customers, Collection $listings, int $count): Collection
    {
        $statuses = ['draft', 'sent', 'viewed', 'approved', 'declined'];
        /** @var Collection<int, Quote> $quotes */
        $quotes = collect();

        for ($i = 0; $i < $count; $i++) {
            $quote = $this->demoQuote($customers, $statuses, $listings);

            $quotes->push($quote);
        }

        return $quotes->values();
    }

    /**
     * One quote for a random customer, with two to four lines.
     *
     * @param  Collection<int, Customer>  $customers
     * @param  array{'draft', 'sent', 'viewed', 'approved', 'declined'}  $statuses
     * @param  Collection<int, Listing>  $listings
     */
    private function demoQuote(Collection $customers, array $statuses, Collection $listings): Quote
    {
        $customer = $customers->random();
        $status = $statuses[array_rand($statuses)];
        $subtotal = mt_rand(1000, 15000) * 100;
        $taxRate = 0.0825;
        $taxCents = (int) round($subtotal * $taxRate);

        $quote = Quote::create([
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
            'created_by_user_id' => $this->user()->id,
            'sent_at' => in_array($status, ['sent', 'viewed', 'approved', 'declined'], true) ? Date::now()->subDays(mt_rand(1, 14)) : null,
            'first_viewed_at' => in_array($status, ['viewed', 'approved', 'declined'], true) ? Date::now()->subDays(mt_rand(0, 10)) : null,
            'approved_at' => $status === 'approved' ? Date::now()->subDays(mt_rand(0, 5)) : null,
            'declined_at' => $status === 'declined' ? Date::now()->subDays(mt_rand(0, 5)) : null,
        ]);

        self::demoQuoteLines($listings, $quote);

        return $quote;
    }

    /**
     * Two to four lines, each a listing of the business.
     *
     * @param  Collection<int, Listing>  $listings
     */
    private static function demoQuoteLines(Collection $listings, Quote $quote): void
    {
        $itemCount = mt_rand(2, 4);
        for ($j = 0; $j < $itemCount; $j++) {
            $listing = $listings->random();
            $qty = mt_rand(1, 3);
            $unitPrice = mt_rand(5000, 40000);
            QuoteItem::create([
                'quote_id' => $quote->id,
                'sort_order' => $j,
                'listing_id' => $listing->id,
                'description' => $listing->title,
                'quantity' => $qty,
                'unit_price_cents' => $unitPrice,
                'line_total_cents' => $qty * $unitPrice,
                'taxable' => true,
            ]);
        }
    }
}
