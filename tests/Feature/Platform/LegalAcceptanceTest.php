<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\ApiTenantStatus;
use App\Mail\Platform\TermsPendingMail;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\User;
use App\Support\LegalTerms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\Feature\Platform\Portal\PortalHelpers;
use Tests\TestCase;

/**
 * The API Terms and the Data Processing Agreement: no account opens without them, a new version is asked
 * again, live keys keep working for the grace days and then stop until the owner accepts; test keys never stop.
 */
final class LegalAcceptanceTest extends TestCase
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
        config(['platform.self_signup' => true, 'platform.legal.version' => '2026-10-14', 'platform.legal.grace_days' => 30]);
        $this->travelTo('2026-10-20 12:00:00');
    }

    public function test_an_account_does_not_open_without_accepting_the_terms(): void
    {
        $this->actingAs(User::factory()->create());
        $body = ['name' => 'Acme Fences', 'region' => 'US-MS', 'locale' => 'en-US', 'billing_email' => 'billing@acme.example'];

        $this->portal('POST', '/portal/api/developer/signup', $body)->assertStatus(422)
            ->assertJsonPath('errors.accept_terms.0', 'Accept the API Terms and the Data Processing Agreement to open the account.');
        $this->assertSame(0, ApiTenant::query()->count());

        $this->portal('POST', '/portal/api/developer/signup', [...$body, 'accept_terms' => true])->assertCreated();
        $tenant = ApiTenant::query()->sole();
        $this->assertSame('2026-10-14', $tenant->terms_version);
        $this->assertInstanceOf(Carbon::class, $tenant->terms_accepted_at);
        $this->assertInstanceOf(Carbon::class, $tenant->dpa_accepted_at);
        $event = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'terms_accepted')->sole();
        $this->assertSame(['version' => '2026-10-14'], $event->details);
    }

    public function test_a_new_version_keeps_live_keys_working_through_the_grace_then_stops_them(): void
    {
        $tenant = $this->tenant(['terms_version' => '2026-10-14']);
        $this->fund($tenant);
        [, $live] = $this->key($tenant);
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        config(['platform.legal.version' => '2026-11-02']);

        $this->travelTo('2026-12-02 23:00:00');
        $this->api('GET', 'regions', $live)->assertOk();

        $this->travelTo('2026-12-03 00:00:01');
        $this->api('GET', 'regions', $live)->assertForbidden()->assertJsonPath('code', 'terms_not_accepted');
        $this->api('GET', 'regions', $test)->assertOk();

        $this->asOwner($tenant);
        $this->portal('POST', '/portal/api/developer/legal/accept', [])->assertStatus(422);
        $this->portal('POST', '/portal/api/developer/legal/accept', ['accept' => true])->assertOk()
            ->assertJsonPath('accepted', true)->assertJsonPath('version', '2026-11-02');
        $this->api('GET', 'regions', $live)->assertOk();
    }

    public function test_the_portal_says_what_is_in_force_and_a_live_key_waits_for_it(): void
    {
        $tenant = $this->tenant(['terms_version' => null, 'terms_accepted_at' => null, 'dpa_accepted_at' => null, 'origin' => 'portal']);
        $this->asOwner($tenant);

        $this->portal('GET', '/portal/api/developer/legal/current')->assertOk()
            ->assertJsonPath('version', '2026-10-14')->assertJsonPath('accepted', false)
            ->assertJsonPath('links.terms', rtrim($this->str(config('app.url')), '/').'/legal/api-terms');
        $this->portal('POST', '/portal/developer/keys', ['name' => 'Live', 'environment' => 'live', 'cidrs' => ['203.0.113.0/24']])
            ->assertStatus(422)->assertJsonPath('errors.environment.0', 'Accept the current API Terms and Data Processing Agreement before making a live key.');
    }

    public function test_owners_with_live_keys_are_reminded_once_a_week_until_they_accept(): void
    {
        $pending = $this->tenant(['terms_version' => null]);
        $this->key($pending);
        $accepted = $this->tenant();
        $this->key($accepted);
        $testOnly = $this->tenant(['terms_version' => null]);
        $this->key($testOnly, ApiKeyEnvironment::Test);

        $this->command('platform:legal-reminders')->assertSuccessful();
        $this->command('platform:legal-reminders')->assertSuccessful();
        Mail::assertQueued(TermsPendingMail::class, 1);
        Mail::assertQueued(TermsPendingMail::class, fn (TermsPendingMail $mail): bool => $mail->tenant->is($pending) && $mail->version === '2026-10-14');

        $this->travel(8)->days();
        $this->command('platform:legal-reminders')->assertSuccessful();
        Mail::assertQueued(TermsPendingMail::class, 2);
    }

    public function test_the_reminder_says_updated_only_to_an_account_that_accepted_before_and_writes_dates_one_way(): void
    {
        $links = ['terms' => '/legal/api-terms', 'dpa' => '/legal/dpa', 'subprocessors' => '/legal/subprocessors', 'privacy_mx' => '/legal/privacidad-mx'];
        $never = new TermsPendingMail($this->tenant(['terms_version' => null]), '2026-10-18', 'November 17, 2026', $links);
        $before = new TermsPendingMail($this->tenant(['terms_version' => '2026-10-14']), '2026-10-18', 'November 17, 2026', $links);

        $never->assertHasSubject('Accept the Estimate API Terms');
        $never->assertSeeInHtml('Data Processing Agreement</a> of October 18, 2026 apply', false);
        $never->assertDontSeeInHtml('updated');

        $before->assertHasSubject('Accept the updated Estimate API Terms');
    }

    public function test_a_past_due_account_still_calling_is_reminded_too(): void
    {
        $pastDue = $this->tenant(['terms_version' => null, 'status' => ApiTenantStatus::PastDue]);
        $this->key($pastDue);

        $this->command('platform:legal-reminders')->assertSuccessful();

        Mail::assertQueued(TermsPendingMail::class, fn (TermsPendingMail $mail): bool => $mail->tenant->is($pastDue));
    }

    public function test_the_published_texts_are_the_files_in_docs_legal(): void
    {
        foreach (['/legal/api-terms', '/legal/api-terms/es', '/legal/dpa', '/legal/dpa/es', '/legal/subprocessors', '/legal/privacidad-mx'] as $path) {
            $this->get($this->portalUrl($path))->assertOk()->assertSee('Hometown Workforce, LLC');
        }

        $this->get($this->portalUrl('/legal/subprocessors/es'))->assertNotFound();
        $this->get($this->portalUrl('/legal/unknown'))->assertNotFound();
        $this->assertStringContainsString('/legal/dpa', LegalTerms::links()['dpa']);
    }
}
