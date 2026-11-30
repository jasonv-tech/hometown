<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The pro's customers read "Total revenue $0", and the panel's customer page "Total spent $0", beside $1,130 of work
 * done: both read lifetime_value_cents, which nothing ever wrote. A customer's work done is their finished jobs'
 * prices, as the home page and Reports count it.
 */
final class ACustomersWorkDoneIsTheirJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pro_and_the_panel_count_the_finished_jobs(): void
    {
        $pro = User::factory()->create([
            'is_contractor' => true, 'active_profile' => 'contractor',
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $pro->onboardingProgress()->forceCreate(['user_id' => $pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $account = User::factory()->create();
        $online = Customer::create(['company_id' => $company->id, 'user_id' => $account->id, 'first_name' => 'Maria', 'last_name' => 'Lopez']);
        $byText = Customer::create(['company_id' => $company->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'phone_e164' => '+16015550147']);
        $job = fn (array $fields): Appointment => tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $company->id, 'status' => 'completed', 'scheduled_at' => now()->subDays(2), 'service_title' => 'Gate repair', ...Typed::keyed($fields),
        ])->save());
        $job(['user_id' => $account->id, 'price' => 350]);
        $job(['user_id' => $account->id, 'price' => 0]);
        $job(['user_id' => $account->id, 'price' => 500, 'status' => 'scheduled', 'scheduled_at' => now()->addDay()]);
        $job(['user_id' => $pro->id, 'customer_id' => $byText->id, 'price' => 780]);

        $page = $this->actingAs($pro)->get('/portal/contractor/customers')->assertOk();
        $this->assertSame(113000, data_get($page->viewData('stats'), 'work_done_cents'));
        $this->assertEqualsCanonicalizing(
            [$online->id => 35000, $byText->id => 78000],
            collect($this->arr($this->viewed($page, 'customers')))->mapWithKeys(fn (mixed $c): array => [Typed::int(data_get($c, 'id')) => data_get($c, 'work_done_cents')])->all(),
        );
        $this->assertSame(35000, data_get($this->actingAs($pro)->get("/portal/contractor/customers/{$online->id}")->assertOk()->viewData('customer'), 'work_done_cents'));

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get("/dashboard/v2/customers/{$account->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('aggregate.work_done_cents', 35000));
    }
}
