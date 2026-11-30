<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Credits\ReserveCreditsAction;
use App\Actions\Credits\SettleCreditHoldAction;
use App\Mail\Platform\BalanceLowMail;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Credits at 20 % of what the lots held send credits.low and an email, once; at zero, credits.exhausted; adding credits starts over. */
final class BalanceAlertMailTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_low_then_exhausted_then_reset_by_new_credits(): void
    {
        Mail::fake();
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant(['billing_email' => 'billing@gulf.example']);
        $this->endpoint($tenant, events: ['credits.low', 'credits.exhausted']);
        $this->fund($tenant, 1000);

        $this->spend($tenant, 790);
        $this->command('platform:notify-balances')->expectsOutput('Sent 0 balance notices.');

        $this->spend($tenant, 10);
        $this->command('platform:notify-balances')->expectsOutput('Sent 1 balance notices.');
        $this->command('platform:notify-balances')->expectsOutput('Sent 0 balance notices.');
        Mail::assertQueued(BalanceLowMail::class, fn (BalanceLowMail $m): bool => ! $m->exhausted && $m->remaining === 200 && $m->hasTo('billing@gulf.example'));
        $this->assertSame(['credits.low', 200], [$this->deliveredAt('type'), $this->deliveredAt('data.object.available')]);

        $this->spend($tenant, 200);
        $this->command('platform:notify-balances')->expectsOutput('Sent 1 balance notices.');
        Mail::assertQueued(BalanceLowMail::class, fn (BalanceLowMail $m): bool => $m->exhausted);

        $this->fund($tenant, 1000);
        $this->command('platform:notify-balances')->expectsOutput('Sent 0 balance notices.');
        $this->spend($tenant, 850);
        $this->command('platform:notify-balances')->expectsOutput('Sent 1 balance notices.');

        $this->assertSame(['credits.low', 'credits.exhausted', 'credits.low'], ApiEvent::query()->orderBy('id')->pluck('type')->all());
        $this->assertSame(0, $this->tenant()->creditBalance(), 'another tenant is untouched');
    }

    public function test_a_tenant_that_never_had_live_credits_hears_nothing(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        BillingCustomer::forTenant($tenant);

        $this->command('platform:notify-balances')->expectsOutput('Sent 0 balance notices.');
        Mail::assertNothingQueued();
    }

    private function spend(ApiTenant $tenant, int $credits): void
    {
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, $credits), 'api_estimate', null, null, null);
    }
}
