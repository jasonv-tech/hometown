<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Anomaly;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Mail\Platform\KeyNewCountryMail;
use App\Mail\Platform\KeyPausedMail;
use App\Models\Platform\ApiKeyEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A key used from a country it never called from: an event, an email, and a pause when the account asks for one. */
final class AnomalyNewCountryTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        config(['platform.anomaly.new_country.enabled' => true, 'platform.anomaly.new_country.header' => 'X-Country-Code']);
    }

    public function test_the_first_country_is_home_and_a_new_one_is_flagged_once(): void
    {
        Mail::fake();
        [$key, $secret] = $this->key($this->tenant(), ApiKeyEnvironment::Live);

        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'US'])->assertOk();
        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'US'])->assertOk();
        $this->assertSame('US', $key->refresh()->last_used_country);
        $this->assertSame(0, ApiKeyEvent::query()->where('event', 'new_country')->count());

        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'RO'])->assertOk();
        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'US'])->assertOk();
        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'RO'])->assertOk();

        // Coming home to the US is not a new country.
        $this->assertSame([['country' => 'RO', 'previous' => 'US']], ApiKeyEvent::query()->where('event', 'new_country')->orderBy('id')->pluck('details')->all());
        Mail::assertQueued(KeyNewCountryMail::class, fn (KeyNewCountryMail $m): bool => $m->country === 'RO' && ! $m->paused);
        $this->assertNull($key->refresh()->paused_at, 'a live key is not paused by default');
    }

    public function test_a_test_key_pauses_by_default_and_sends_one_email(): void
    {
        Mail::fake();
        [$key, $secret] = $this->key($this->tenant(), ApiKeyEnvironment::Test);

        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'US']);
        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'NG']);

        $this->assertNotNull($key->refresh()->paused_at);
        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'NG'])->assertStatus(403)->assertJsonPath('code', 'api_key_paused');
        Mail::assertQueued(KeyNewCountryMail::class, fn (KeyNewCountryMail $m): bool => $m->paused);
        Mail::assertNotQueued(KeyPausedMail::class);
    }

    public function test_without_a_country_header_the_rule_is_off(): void
    {
        config(['platform.anomaly.new_country.header' => null]);
        [$key, $secret] = $this->key($this->tenant(), ApiKeyEnvironment::Test);

        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'US']);
        $this->api('GET', 'me', $secret, headers: ['X-Country-Code' => 'NG']);

        $this->assertNull($key->refresh()->last_used_country);
        $this->assertNull($key->refresh()->paused_at);
    }
}
