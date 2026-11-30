<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Contracts\Pricing\EstimatorContract;
use App\Services\Platform\LoadTestEstimator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Override;
use Tests\TestCase;

/** PLATFORM_STUB_MODEL answers every estimate from the sandbox fence for a load test, and production never honors it. */
final class StubModelOnlyOutsideProductionTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_outside_production_a_live_estimate_prices_the_sandbox_fence_without_a_model_call(): void
    {
        config(['platform.stub_model' => true]);
        $this->app->forgetInstance(EstimatorContract::class);
        [, $secret] = $this->key($tenant = $this->tenant());
        $this->fund($tenant, 100);

        $answer = $this->estimate($secret)->assertOk()->assertHeader('X-Credits-Used', '10')->assertHeader('X-Credits-Remaining', '90');

        $this->assertSame(0, $this->modelCalls);
        $fixture = $this->arr(json_decode((string) file_get_contents(resource_path('sandbox/estimates/'.config('platform.current_version').'/priced.json')), true));
        foreach (['status', 'task', 'scope', 'labor', 'price', 'steps'] as $field) {
            $this->assertEquals($fixture[$field] ?? null, $answer->json($field), "{$field} differs from the sandbox priced fixture");
        }
    }

    public function test_production_ignores_it_and_raises_an_alert(): void
    {
        config(['platform.stub_model' => true]);
        $this->app->instance('env', 'production');
        $this->app->forgetInstance(EstimatorContract::class);

        $alerts = [];
        Log::listen(static function (MessageLogged $logged) use (&$alerts): void {
            if ($logged->level === 'alert') {
                $alerts[] = $logged->message;
            }
        });

        $this->assertNotInstanceOf(LoadTestEstimator::class, resolve(EstimatorContract::class));
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('PLATFORM_STUB_MODEL', $alerts[0]);
    }

    public function test_off_by_default(): void
    {
        $this->assertFalse((bool) config('platform.stub_model'));
        $this->assertNotInstanceOf(LoadTestEstimator::class, resolve(EstimatorContract::class));
    }
}
