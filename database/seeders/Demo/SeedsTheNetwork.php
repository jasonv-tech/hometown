<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\ContractorConnection;
use App\Models\Invoice;
use App\Models\JobReferral;
use App\Models\Listing;
use App\Models\Payout;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/** Other businesses around the demo one: its connections, referrals and payouts. */
trait SeedsTheNetwork
{
    /**
     * @return Collection<int, Company>
     */
    private function seedFakeContractorCompanies(int $count): Collection
    {
        $companyNames = ["Mike's Plumbing Co.", 'Elite Electrical Solutions', 'CoolBreeze HVAC'];
        /** @var Collection<int, Company> $companies */
        $companies = collect();

        for ($i = 0; $i < $count; $i++) {
            $fakeUser = User::firstOrCreate(
                ['email' => "fake_contractor_{$i}@demo.wf"],
                [
                    'first_name' => $this->pick($this->firstNames),
                    'last_name' => $this->pick($this->lastNames),
                    'password' => bcrypt('demo1234'),
                    'is_contractor' => true,
                    'contractor_status' => 'approved',
                    'contractor_verification_status' => 'verified',
                    'contractor_account_status' => 'active',
                    'verification_reviewed_at' => now(),
                    'email_verified_at' => now(),
                    'is_active' => true,
                    'portal_v2_enabled' => true,
                ],
            );

            $company = Company::firstOrCreate(
                ['owner_id' => $fakeUser->id],
                [
                    'name' => $companyNames[$i] ?? "Demo Contractor #{$i}",
                    'zipcode' => (string) mt_rand(39501, 39576),
                    'service_area' => 'Gulfport, MS',
                    'is_active' => true,
                    'hourly_rate' => mt_rand(60, 130),
                    'funds' => 0,
                    'sales' => mt_rand(10000, 80000),
                    'revenue' => mt_rand(8000, 60000),
                ],
            );

            $companies->push($company);
        }

        return $companies->values();
    }

    /**
     * @param  Collection<int, Company>  $fakeCompanies
     * @param  Collection<int, Listing>  $listings
     */
    private function seedClientAppointments(Collection $fakeCompanies, Collection $listings, int $count): void
    {
        $statuses = ['scheduled', 'scheduled', 'in_progress', 'completed', 'completed', 'completed', 'cancelled', 'rescheduled'];

        for ($i = 0; $i < $count; $i++) {
            $company = $fakeCompanies->random();
            $listing = $listings->random();
            $status = $statuses[array_rand($statuses)];
            $daysOffset = $status === 'completed' ? mt_rand(1, 60) : mt_rand(-2, 14);

            Appointment::create([
                'listing_id' => $listing->id,
                'user_id' => $this->user()->id,
                'company_id' => $company->id,
                'price' => mt_rand(80, 400),
                'details' => 'Service requested from '.$company->name,
                'ordered_at' => Date::now()->subDays(mt_rand(3, 30)),
                'scheduled_at' => $status === 'completed'
                    ? Date::now()->subDays($daysOffset)
                    : Date::now()->addDays($daysOffset)->setHour(mt_rand(8, 17)),
                'contact_phone' => $this->fictionalPhone(mt_rand(51, 99), '662'),
                'time_estimate_minutes' => [60, 90, 120][mt_rand(0, 2)],
                'status' => $status,
                'rating' => $status === 'completed' ? mt_rand(4, 5) : null,
            ]);
        }
    }

    /**
     * @param  Collection<int, Company>  $fakeCompanies
     */
    private function seedClientInvoices(Collection $fakeCompanies, int $count): void
    {
        $statuses = ['issued', 'issued', 'paid', 'paid', 'paid'];

        for ($i = 0; $i < $count; $i++) {
            $company = $fakeCompanies->random();
            $status = $statuses[$i % count($statuses)];
            $subtotal = round(mt_rand(10000, 150000) / 100, 2);
            $tax = round($subtotal * 0.0825, 2);
            $total = $subtotal + $tax;

            Invoice::create([
                'number' => Invoice::nextNumberFor(Typed::int($company->id)),
                'user_id' => $this->user()->id,
                'company_id' => $company->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'amount' => $total,
                'currency' => 'USD',
                'status' => $status,
                'issued_at' => Date::now()->subDays(mt_rand(5, 30)),
                'due_at' => Date::now()->addDays(mt_rand(5, 30)),
                'paid_at' => $status === 'paid' ? Date::now()->subDays(mt_rand(0, 10)) : null,
                'notes' => 'Invoice from '.$company->name,
            ]);
        }
    }

    /**
     * @param  Collection<int, Company>  $fakeCompanies
     */
    private function seedContractorConnections(Collection $fakeCompanies, int $count): void
    {
        $statuses = ['accepted', 'accepted', 'accepted', 'pending', 'accepted'];

        for ($i = 0; $i < min($count, $fakeCompanies->count() + 2); $i++) {
            $connectedUser = $i < $fakeCompanies->count()
                ? User::query()->find($fakeCompanies[$i]?->owner_id)
                : User::where('id', '!=', $this->user()->id)->inRandomOrder()->first();

            if (($connectedUser === null)) {
                continue;
            }

            ContractorConnection::firstOrCreate(
                ['user_id' => $this->user()->id, 'connected_user_id' => $connectedUser->id],
                [
                    'status' => $statuses[$i % count($statuses)],
                    'trust_level' => mt_rand(50, 100),
                    'invited_via' => ['app', 'email', 'sms'][mt_rand(0, 2)],
                    'note' => 'Connected through the platform.',
                ],
            );
        }
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     * @param  Collection<int, Company>  $fakeCompanies
     */
    private function seedJobReferrals(Collection $appointments, Collection $fakeCompanies, int $count): void
    {
        $completedAppts = $appointments->where('status', 'completed')->values();
        $statuses = ['open', 'claimed', 'expired'];

        for ($i = 0; $i < min($count, $completedAppts->count()); $i++) {
            $appt = $completedAppts[$i] ?? null;
            if ($appt === null) {
                break;
            }

            $toUser = User::query()->find($fakeCompanies->random()->owner_id);
            if (($toUser === null)) {
                continue;
            }

            JobReferral::create([
                'appointment_id' => $appt->id,
                'from_user_id' => $this->user()->id,
                'to_user_id' => $toUser->id,
                'status' => $statuses[$i % count($statuses)],
                'reason' => 'Client needs additional '.$this->pick($this->serviceTypes).' work.',
                'commission_bps' => mt_rand(500, 1500),
                'expires_at' => Date::now()->addDays(mt_rand(7, 30)),
                'claimed_at' => $statuses[$i % count($statuses)] === 'claimed' ? Date::now()->subDays(mt_rand(1, 5)) : null,
            ]);
        }
    }

    private function seedPayouts(int $count): void
    {
        $statuses = ['paid', 'pending', 'processing'];

        for ($i = 0; $i < $count; $i++) {
            $periodEnd = Date::now()->subWeeks($i);
            $periodStart = $periodEnd->copy()->subWeek();

            Payout::create([
                'user_id' => $this->user()->id,
                'amount' => round(mt_rand(50000, 300000) / 100, 2),
                'currency' => 'USD',
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'status' => $statuses[$i % count($statuses)],
                'processed_at' => $statuses[$i % count($statuses)] === 'paid' ? $periodEnd->addDays(2) : null,
                'provider_ref' => $statuses[$i % count($statuses)] === 'paid' ? 'po_'.Str::random(16) : null,
                'notes' => 'Weekly payout — period '.$periodStart->format('M d').' to '.$periodEnd->format('M d'),
            ]);
        }
    }
}
