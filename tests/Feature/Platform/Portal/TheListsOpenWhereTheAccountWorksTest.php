<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Enums\Platform\ApiKeyEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** An account with only test keys opens its lists on test; the first live key moves them to live. */
final class TheListsOpenWhereTheAccountWorksTest extends TestCase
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

    public function test_the_lists_open_on_test_until_a_live_key_exists(): void
    {
        $tenant = $this->tenant();
        $this->key($tenant, ApiKeyEnvironment::Test);
        $this->asOwner($tenant, confirmed: false);
        $this->assertSame('test', $this->propsOf('/portal/developer/logs')['startIn'] ?? null);

        [$live] = $this->key($tenant);
        $this->assertSame('live', $this->propsOf('/portal/developer/usage')['startIn'] ?? null);

        $live->forceFill(['revoked_at' => now()])->save();
        $this->assertSame('test', $this->propsOf('/portal/developer/logs')['startIn'] ?? null);
    }
}
