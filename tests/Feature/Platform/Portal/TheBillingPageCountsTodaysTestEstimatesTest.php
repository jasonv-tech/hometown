<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Test keys spend no credits: the billing page shows the day's allowance they share, the same count the API enforces. */
final class TheBillingPageCountsTodaysTestEstimatesTest extends TestCase
{
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_the_page_shows_the_test_estimates_made_today_out_of_the_daily_cap(): void
    {
        $tenant = $this->tenant();
        $tenant->takeTestEstimate();
        $tenant->takeTestEstimate();
        $this->tenant()->takeTestEstimate();
        $this->asOwner($tenant, confirmed: false);

        $props = $this->propsOf('/portal/developer/billing');

        $this->assertSame(['used' => 2, 'cap' => 200], $this->arr($props['testToday'] ?? null));
        $this->assertSame(['live'], array_keys($this->arr($props['balance'] ?? null)));
    }
}
