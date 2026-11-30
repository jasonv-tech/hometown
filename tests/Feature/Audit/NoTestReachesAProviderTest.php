<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Services\Telnyx\TelnyxService;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use SimpleXMLElement;
use Stripe\Exception\AuthenticationException;
use Stripe\Refund;
use Stripe\Stripe;
use Tests\TestCase;

/**
 * The suite read TELNYX_API_KEY from.env, and about 30 sends a run still left for api.telnyx.com with a made-up key.
 * Every provider key is pinned empty in both test configs, with the clock and the stale-job window, so a developer's
 * .env changes neither what a test reaches nor what it asserts.
 */
final class NoTestReachesAProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_text_sent_with_a_key_stays_on_the_machine(): void
    {
        config(['services.telnyx.api_key' => 'test-key', 'services.telnyx.default_from' => '+12285550100']);

        $id = resolve(TelnyxService::class)->send('+12285550147', 'On my way');

        $this->assertNull($id);
        $this->assertCount(1, $this->telnyxRequests);
        $this->assertSame('https://api.telnyx.com/v2/messages', (string) $this->telnyxRequests[0]->getUri());
        // The failed send is still on record, which is how the SMS tests see that a text was attempted.
        $this->assertDatabaseHas('sms_messages', ['to' => '+12285550147', 'status' => 'failed']);
    }

    public function test_the_suite_runs_without_provider_credentials(): void
    {
        foreach (['services.telnyx.api_key', 'firebase.credentials', 'stripe.platform_secret', 'services.openai.key', 'services.openai.admin_key', 'services.deepseek.key', 'services.resend.key', 'services.google.maps_api_key'] as $key) {
            $this->assertEmpty(config($key), "{$key} has a value in the suite");
        }
    }

    /** A charge the service would make: Stripe refuses it here, before anything leaves the machine. */
    public function test_a_stripe_call_stays_on_the_machine(): void
    {
        $this->expectException(AuthenticationException::class);

        Stripe::setApiKey(Typed::string(config('stripe.platform_secret')));
        Refund::create(['payment_intent' => 'pi_test', 'amount' => 100]);
    }

    public function test_both_test_configs_pin_what_a_local_env_could_change(): void
    {
        $pinned = [
            'TELNYX_API_KEY' => '', 'FIREBASE_CREDENTIALS' => '', 'STRIPE_SECRET' => '', 'OPENAI_API_KEY' => '',
            'OPENAI_ADMIN_KEY' => '', 'DEEPSEEK_API_KEY' => '', 'RESEND_KEY' => '', 'GOOGLE_MAPS_API_KEY' => '',
            'APP_TIMEZONE' => 'UTC', 'OFFER_STALE_JOB_HOURS' => '336',
        ];
        // A .env that already has them empty hides a missing line, so the files themselves are read.
        foreach (['phpunit.xml', 'phpunit.mariadb.xml'] as $file) {
            $xml = simplexml_load_file(base_path($file));
            $this->assertNotFalse($xml, "{$file} does not read as XML");
            foreach ($pinned as $name => $value) {
                $env = $xml->xpath("/phpunit/php/env[@name='{$name}']")[0] ?? null;

                $this->assertInstanceOf(SimpleXMLElement::class, $env, "{$file} does not set {$name}");
                $this->assertSame($value, (string) $env['value'], "{$file} gives {$name} another value");
                $this->assertSame('true', (string) $env['force'], "{$file} lets the environment override {$name}");
            }
        }
    }
}
