<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Http\Middleware\RequireConfirmedPassword;
use App\Models\Platform\ApiKeyEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Override;
use Tests\TestCase;

/** The tenant's owner makes, rotates and revokes keys in the portal, after confirming the password. */
final class DeveloperPortalTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['password' => Hash::make('correct horse battery')]);
    }

    public function test_the_owner_sees_the_account_and_someone_else_sees_how_to_join(): void
    {
        $tenant = $this->tenant(['owner_user_id' => $this->owner->id]);

        $this->actingAs($this->owner)->get('/portal/developer')->assertOk()->assertViewHas('page', 'developer-dashboard')
            ->assertViewHas('props', static fn (array $props): bool => data_get($props, 'tenant.id') === $tenant->public_id);
        $this->actingAs(User::factory()->create())->get('/portal/developer')->assertOk()->assertViewHas('props', static fn (array $props): bool => array_key_exists('tenant', $props) && $props['tenant'] === null);
    }

    public function test_the_owners_account_menu_leads_to_the_api_and_nobody_elses_does(): void
    {
        $this->tenant(['owner_user_id' => $this->owner->id]);

        $this->assertTrue($this->owner->getProfileContext()['hasApiAccess'] ?? null);
        $this->assertFalse(User::factory()->create()->getProfileContext()['hasApiAccess'] ?? null);
    }

    public function test_a_key_is_made_after_the_password_and_its_secret_shown_once(): void
    {
        $this->tenant(['owner_user_id' => $this->owner->id]);

        $this->actingAs($this->owner)->postJson('/portal/developer/keys', ['name' => 'Server', 'environment' => 'test'])
            ->assertStatus(423)->assertJsonPath('code', 'password_confirmation_required');
        $this->postJson('/portal/account/security/confirm-password', ['password' => 'wrong'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->postJson('/portal/account/security/confirm-password', ['password' => 'correct horse battery'])->assertOk();
        $made = $this->postJson('/portal/developer/keys', ['name' => 'Server', 'environment' => 'test'])
            ->assertCreated()->assertHeader('Cache-Control', 'no-store, private');

        $secret = $made->json('secret');
        $this->assertIsString($secret);
        $this->assertStringStartsWith('hw_test_', $secret);
        $this->assertSame(['created'], ApiKeyEvent::pluck('event')->all());
        $this->actingAs($this->owner)->get('/portal/developer')->assertDontSee($secret);
        $this->api('GET', 'me', $secret)->assertOk();
    }

    public function test_a_live_key_needs_addresses_during_the_beta(): void
    {
        $this->tenant(['owner_user_id' => $this->owner->id]);
        $this->actingAs($this->owner)->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);

        $this->postJson('/portal/developer/keys', ['name' => 'Live', 'environment' => 'live'])
            ->assertStatus(422)->assertJsonValidationErrors('cidrs');
        $this->postJson('/portal/developer/keys', ['name' => 'Live', 'environment' => 'live', 'cidrs' => ['not an address']])
            ->assertStatus(422)->assertJsonValidationErrors('cidrs.0');
        $this->postJson('/portal/developer/keys', ['name' => 'Live', 'environment' => 'live', 'cidrs' => ['203.0.113.0/24']])
            ->assertCreated();
    }

    public function test_rotating_and_revoking_touch_only_the_owners_keys(): void
    {
        $tenant = $this->tenant(['owner_user_id' => $this->owner->id]);
        [$key] = $this->key($tenant);
        [$theirs] = $this->key($this->tenant());
        $this->actingAs($this->owner)->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);

        $this->postJson("/portal/developer/keys/{$theirs->public_id}/revoke")->assertNotFound();
        $rotated = $this->postJson("/portal/developer/keys/{$key->public_id}/rotate")->assertCreated();
        $this->assertNotNull($rotated->json('old.expires_at'));
        $this->postJson("/portal/developer/keys/{$key->public_id}/revoke")->assertOk();
        $this->assertNotNull($key->fresh()?->revoked_at);
        $this->assertNull($theirs->fresh()?->revoked_at);
    }

    public function test_every_write_on_keys_sits_behind_the_password_and_reading_does_not(): void
    {
        $writes = collect(Route::getRoutes()->getRoutes())->filter(static fn (RouteDefinition $r): bool => str_starts_with($r->uri(), 'portal/developer/keys')
            && collect($r->methods())->intersect(['POST', 'PATCH', 'PUT', 'DELETE'])->isNotEmpty());

        $this->assertCount(7, $writes);
        foreach ($writes as $route) {
            $this->assertContains('password.confirm', $route->gatherMiddleware(), $route->uri());
        }

        $this->assertNotContains('password.confirm', Route::getRoutes()->getByName('portal.developer')?->gatherMiddleware() ?? ['missing route']);
        $this->assertNotContains('password.confirm', Route::getRoutes()->getByName('portal.developer.keys')?->gatherMiddleware() ?? ['missing route']);
    }
}
