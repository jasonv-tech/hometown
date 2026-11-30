<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Until the account has a live key, the dashboard lists what one needs, each step met or not; then the list goes. */
final class TheDashboardSaysWhatALiveKeyNeedsTest extends TestCase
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

    public function test_the_steps_follow_the_account_and_leave_with_the_first_live_key(): void
    {
        $tenant = $this->tenant(['origin' => 'portal']);
        $this->ownerOf($tenant)->forceFill(['email_verified_at' => now(), 'phone' => null])->save();
        $this->asOwner($tenant, confirmed: false);

        $this->assertSame(['terms' => true, 'email' => true, 'phone' => false, 'card' => false], $this->propsOf('/portal/developer')['goLive'] ?? null);

        $this->key($tenant);
        $props = $this->propsOf('/portal/developer');
        $this->assertArrayHasKey('goLive', $props);
        $this->assertNull($props['goLive']);
    }

    public function test_an_account_opened_by_hand_only_needs_the_terms(): void
    {
        $tenant = $this->tenant(['origin' => 'manual', 'terms_version' => null]);
        $this->asOwner($tenant, confirmed: false);

        $this->assertSame(['terms' => false], $this->propsOf('/portal/developer')['goLive'] ?? null);
    }
}
