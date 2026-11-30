<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The pro's Earnings page answered 500 after its payload lost a key the Blade
 * view still printed, and no test opened the page. Every page in both portals
 * opens here, for a pro with a job and for a customer with one.
 */
final class EveryPortalPageOpensTest extends TestCase
{
    use RefreshDatabase;

    private const array PRO_PAGES = [
        '/portal/contractor', '/portal/contractor/analytics', '/portal/contractor/calendar', '/portal/contractor/customers',
        '/portal/contractor/daily-briefing', '/portal/contractor/earnings', '/portal/contractor/end-of-day', '/portal/contractor/invites',
        '/portal/contractor/invoices', '/portal/contractor/leaderboard', '/portal/contractor/leads', '/portal/contractor/messages',
        '/portal/contractor/network', '/portal/contractor/payments', '/portal/contractor/projects',
        '/portal/contractor/public-profile', '/portal/contractor/quests', '/portal/contractor/quick-schedule', '/portal/contractor/quotes',
        '/portal/contractor/referrals', '/portal/contractor/reviews', '/portal/contractor/tasks', '/portal/contractor/verification',
        '/portal/account', '/portal/support',
    ];

    private const array CUSTOMER_PAGES = [
        '/portal/client', '/portal/client/account', '/portal/client/activity', '/portal/client/appointments', '/portal/client/favorites',
        '/portal/client/invoices', '/portal/client/notifications', '/portal/client/quotes', '/portal/client/referrals',
        '/portal/client/reviews', '/portal/chat', '/portal/support',
    ];

    public function test_every_page_opens_for_a_pro_and_for_a_customer(): void
    {
        $this->withoutVite();
        $pro = User::factory()->create([
            'is_contractor' => true, 'active_profile' => 'contractor', 'email_verified_at' => now(),
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $pro->onboardingProgress()->forceCreate(['user_id' => $pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = User::factory()->create(['email_verified_at' => now(), 'active_profile' => 'client']);
        $job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2), 'service_title' => 'Gate repair', 'price' => 180,
        ]);

        foreach ([...self::PRO_PAGES, "/portal/contractor/projects/{$job->id}"] as $url) {
            $status = $this->actingAs($pro)->get($url)->getStatusCode();
            $this->assertContains($status, [200], "{$url} answered {$status} to a pro");
        }

        foreach ([...self::CUSTOMER_PAGES, "/portal/client/appointments/{$job->id}"] as $url) {
            $status = $this->actingAs($customer)->get($url)->getStatusCode();
            $this->assertContains($status, [200], "{$url} answered {$status} to a customer");
        }
    }
}
