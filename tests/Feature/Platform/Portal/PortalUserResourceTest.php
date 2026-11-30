<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Http\Resources\Portal\PortalUserResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A portal page carries only what the shell shows of its user: no password hash, billing id or entitlement. */
final class PortalUserResourceTest extends TestCase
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

    public function test_the_html_of_every_developer_page_leaves_secrets_out(): void
    {
        $tenant = $this->tenant();
        $owner = $this->ownerOf($tenant);
        $owner->forceFill(['remember_token' => 'remember-me-token-123'])->save();
        $hash = $this->str($owner->refresh()->getAuthPassword());
        $this->actingAs($owner);

        foreach (['', '/keys', '/usage', '/logs', '/billing', '/retention', '/playground', '/webhooks'] as $page) {
            $html = (string) $this->get($this->portalUrl("/portal/developer{$page}"))->assertOk()->getContent();
            foreach (['"password', $hash, 'stripe_customer_id', 'app_entitlements', 'remember_token', 'remember-me-token-123'] as $secret) {
                $this->assertStringNotContainsString($secret, $html, "{$page} shows {$secret}");
            }
        }
    }

    public function test_it_keeps_exactly_the_fields_the_shell_reads(): void
    {
        $user = $this->ownerOf($this->tenant());

        $this->assertSame(
            ['id', 'first_name', 'last_name', 'email', 'email_verified', 'language', 'timezone', 'country', 'is_contractor', 'active_profile', 'profile_picture', 'created_at'],
            array_keys(PortalUserResource::of($user)),
        );
    }
}
