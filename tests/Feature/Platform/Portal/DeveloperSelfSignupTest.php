<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Models\Company;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\User;
use App\Models\UserProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A developer opens an account alone: the user without any of a contractor's rows, then the tenant, its billing customer and a test key. */
final class DeveloperSelfSignupTest extends TestCase
{
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        Mail::fake();
        config(['platform.self_signup' => true]);
    }

    public function test_registering_as_a_developer_makes_only_the_user(): void
    {
        $this->post($this->portalUrl('/register'), [
            'account_type' => 'developer', 'first_name' => 'Ada', 'last_name' => 'Ruiz', 'email' => 'ada@example.com',
            'phone' => '+16015550123', 'password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery',
        ])->assertRedirect('/verify-email');

        $user = User::query()->where('email', 'ada@example.com')->firstOrFail();
        $this->assertSame('developer', $user->active_profile);
        $this->assertFalse((bool) $user->is_contractor);
        $this->assertSame(0, Company::query()->count());
        $this->assertSame(0, UserProgress::query()->where('user_id', $user->id)->count());
    }

    public function test_a_developer_account_is_closed_while_self_signup_is_off(): void
    {
        config(['platform.self_signup' => false]);

        $this->post($this->portalUrl('/register'), [
            'account_type' => 'developer', 'first_name' => 'Ada', 'last_name' => 'Ruiz', 'email' => 'ada@example.com',
            'phone' => '+16015550123', 'password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery',
        ])->assertSessionHasErrors('account_type');
        $this->actingAs(User::factory()->create())->get($this->portalUrl('/portal/developer/signup'))->assertNotFound();
        $this->portal('POST', '/portal/api/developer/signup', ['name' => 'Acme'])->assertNotFound();
    }

    public function test_the_first_region_is_the_one_of_the_country_on_the_profile_however_it_is_written(): void
    {
        foreach (['Mexico' => 'MX', 'MEX' => 'MX', 'España' => 'ES', 'USA' => 'US-MS', 'Narnia' => 'US-MS'] as $country => $first) {
            $this->actingAs(User::factory()->create(['country' => $country]));
            $regions = $this->arr($this->propsOf('/portal/developer/signup')['regions'] ?? null);
            $this->assertSame($first, data_get($regions, '0.code'), $country);
        }
    }

    public function test_opening_the_account_makes_the_tenant_its_billing_customer_and_a_test_key(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);
        $this->actingAs($user);
        $this->get($this->portalUrl('/portal/developer'))->assertRedirect('/portal/developer/signup');
        $this->assertSame(['US-MS', 'MX', 'ES', 'GB'], array_column($this->arr($this->propsOf('/portal/developer/signup')['regions'] ?? null), 'code'), 'home region first, then by name');

        $made = $this->portal('POST', '/portal/api/developer/signup', ['name' => 'Acme Fences', 'region' => 'MX', 'locale' => 'es-MX', 'billing_email' => 'billing@acme.example', 'accept_terms' => true, 'tax_id' => 'AAA010101AAA'])
            ->assertCreated()->assertJsonPath('redirect', '/portal/developer');

        $tenant = ApiTenant::query()->where('owner_user_id', $user->id)->firstOrFail();
        $this->assertSame(['portal', 'active', 'MXN', 'es-MX', 'MX'], [$tenant->origin, $tenant->status->value, $tenant->currency, $tenant->locale, $tenant->region_code]);
        $this->assertSame('AAA010101AAA', data_get($tenant->settings, 'tax.tax_id'));
        $this->assertSame(1, BillingCustomer::query()->where('owner_type', 'api_tenant')->where('owner_id', $tenant->id)->count());
        $key = ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->sole();
        $this->assertSame('test', $key->environment->value);
        $this->assertStringStartsWith('hw_test_', $this->str($made->json('secret')));
        $this->get($this->portalUrl('/portal/developer/signup'))->assertRedirect('/portal/developer');
        $this->portal('POST', '/portal/api/developer/signup', ['name' => 'Again', 'region' => 'MX', 'locale' => 'es-MX', 'billing_email' => 'b@acme.example'])->assertStatus(422);
    }

    public function test_a_region_hometown_does_not_price_is_refused_by_field(): void
    {
        $this->actingAs(User::factory()->create());

        $this->portal('POST', '/portal/api/developer/signup', ['name' => 'Acme', 'region' => 'FR', 'locale' => 'en-US', 'billing_email' => 'b@acme.example', 'accept_terms' => true])
            ->assertStatus(422)->assertJsonValidationErrors('region');
        $this->assertSame(0, ApiTenant::query()->count());
    }

    public function test_a_live_key_waits_for_a_verified_email_a_phone_and_a_card(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['phone' => '+16015550123', 'email_verified_at' => null])->save();
        $tenant = $this->tenant(['owner_user_id' => $user->id, 'origin' => 'portal']);
        $this->asOwner($tenant);

        $this->portal('POST', '/portal/developer/keys', ['name' => 'Live', 'environment' => 'live', 'cidrs' => ['203.0.113.0/24']])
            ->assertStatus(422)->assertJsonPath('errors.environment.0', 'Verify your email address before making a live key.');
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($user->refresh());
        $this->portal('POST', '/portal/developer/keys', ['name' => 'Live', 'environment' => 'live', 'cidrs' => ['203.0.113.0/24']])
            ->assertStatus(422)->assertJsonPath('errors.environment.0', 'A live key needs a card on file. Add one in Billing.');
        $this->portal('POST', '/portal/developer/keys', ['name' => 'Test', 'environment' => 'test'])->assertCreated();
    }

    public function test_a_developer_lands_on_the_developer_portal(): void
    {
        $user = User::factory()->create(['active_profile' => 'developer', 'is_contractor' => false, 'password' => Hash::make('correct horse battery')]);

        $this->post($this->portalUrl('/login'), ['email' => $user->email, 'password' => 'correct horse battery'])->assertRedirect('/portal/developer');
    }
}
