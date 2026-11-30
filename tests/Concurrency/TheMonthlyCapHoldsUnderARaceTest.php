<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Credits\ReserveCreditsAction;
use App\Domain\Credits\MonthlyCapReached;
use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditHold;
use App\Models\PricingRegion;
use App\Models\User;
use Illuminate\Support\Str;

/** Two live calls for the last credits under a tenant's monthly cap: the second waits for the first, and is then refused. */
final class TheMonthlyCapHoldsUnderARaceTest extends ConcurrencyTestCase
{
    public function test_the_second_reservation_waits_and_the_cap_is_never_passed(): void
    {
        $tenant = $this->cappedTenant(20);
        resolve(GrantCreditsAction::class)->execute($tenant, 100, null, 'admin', 'race-'.Str::ulid());

        $this->assertTrue($this->bothCannotProceed(static fn (): ?CreditHold => resolve(ReserveCreditsAction::class)->execute($tenant->refresh(), 15)), 'the second call read the cap while the first held its credits');
        $this->assertSame(0, CreditHold::query()->count(), 'both reservations were rolled back by the harness');

        resolve(ReserveCreditsAction::class)->execute($tenant->refresh(), 15);
        $this->expectException(MonthlyCapReached::class);
        resolve(ReserveCreditsAction::class)->execute($tenant->refresh(), 15);
    }

    private function cappedTenant(int $cap): ApiTenant
    {
        $owner = User::query()->create([
            'first_name' => 'Dana', 'last_name' => 'Reyes', 'email' => uniqid('dana').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $region = PricingRegion::query()->firstOrCreate(['code' => 'US-MS'], [
            'name' => 'Mississippi Gulf Coast', 'country_code' => 'US', 'currency' => 'USD', 'default_locale' => 'en-US',
            'default_timezone' => 'America/Chicago', 'status' => 'active',
        ]);

        $tenant = ApiTenant::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Roofline Estimates', 'slug' => 'roofline-'.Str::lower(Str::random(6)), 'origin' => 'admin',
            'status' => ApiTenantStatus::Active, 'country_code' => 'US', 'currency' => 'USD', 'locale' => 'en-US', 'timezone' => 'America/Chicago',
            'region_code' => $region->code, 'billing_email' => $owner->email, 'rate_limit_per_minute' => 60, 'daily_request_cap' => 1000,
        ]);
        $tenant->forceFill(['monthly_credit_cap' => $cap])->save();

        return $tenant;
    }
}
