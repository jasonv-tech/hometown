<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Anomaly;

use App\Actions\Platform\PauseApiKeyAction;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Services\Platform\ApiKeyService;
use App\Support\LaravelClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use OTPHP\TOTP;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

final class PlatformAnomaliesPageTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_the_team_sees_what_fired_and_which_keys_are_paused(): void
    {
        Mail::fake();
        config(['auth.two_factor.enforce' => true]);
        $this->freezeSecond();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $setup = resolve(TwoFactorService::class)->begin($admin);
        resolve(TwoFactorService::class)->confirm($admin->refresh(), TOTP::createFromSecret($setup['secret'], new LaravelClock)->now());
        [$key] = $this->key($this->tenant(['name' => 'Gulf Estimates']));
        resolve(ApiKeyService::class)->record($key, 'anomaly', details: ['rule' => 'error_ratio', 'requests' => 120, 'refused' => 90, 'ratio' => 0.75]);
        resolve(PauseApiKeyAction::class)($key, 'error_ratio');

        $this->actingAs($admin->refresh())->get('/dashboard/v2/platform/anomalies')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('events', 2)
            ->where('events.1.event', 'anomaly')
            ->where('events.1.rule', 'error_ratio')
            ->where('events.1.tenant', 'Gulf Estimates')
            ->where('paused.0.prefix', $key->prefix));
    }
}
