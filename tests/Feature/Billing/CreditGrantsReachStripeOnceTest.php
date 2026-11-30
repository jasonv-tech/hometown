<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Credits\GrantCreditsAction;
use App\Enums\Platform\ApiTenantStatus;
use App\Jobs\Billing\MirrorCreditGrantJob;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\CreditLot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Override;
use RuntimeException;
use Tests\TestCase;

/** Every live lot Stripe should know reaches it as one Credit Grant: never for a lot rolled back, never twice. */
final class CreditGrantsReachStripeOnceTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_an_invoice_whose_handling_failed_leaves_no_grant_and_its_retry_makes_one(): void
    {
        $tenant = $this->tenant(['status' => ApiTenantStatus::PastDue]);
        $this->billed($tenant);
        $this->paidInvoice('evt_paid', 'in_1', 'cus_'.$tenant->id, [$this->line('price_10000')]);
        $failOnce = true;
        ApiTenantEvent::creating(static function (ApiTenantEvent $event) use (&$failOnce): void {
            if ($failOnce && data_get($event->details, 'via') === 'invoice_paid') {
                $failOnce = false;

                throw new RuntimeException('The database went away');
            }
        });

        $this->assertThrows(fn () => $this->deliver('evt_paid'), RuntimeException::class);
        $this->assertSame(0, CreditLot::query()->count());
        $this->assertSame([], $this->stripe->grants, 'Stripe never hears of a lot that was rolled back');

        $this->deliver('evt_paid');

        $this->assertCount(1, $this->stripe->grants);
        $this->assertSame(ApiTenantStatus::Active, $tenant->refresh()->status);
    }

    public function test_a_grant_stripe_refused_goes_out_on_the_next_sweep_once(): void
    {
        Queue::fake([MirrorCreditGrantJob::class]);
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->paidInvoice('evt_paid', 'in_2', 'cus_'.$tenant->id, [$this->line('price_2500')]);
        $this->deliver('evt_paid');
        $lot = CreditLot::query()->sole();
        $this->stripe->grantsFail = true;
        $this->assertThrows(fn () => app()->call([new MirrorCreditGrantJob($lot->id), 'handle']), RuntimeException::class);

        $this->travel(11)->minutes();
        $this->assertSame(0, Artisan::call('billing:mirror-grants'));
        Queue::assertPushed(MirrorCreditGrantJob::class, static fn (MirrorCreditGrantJob $job): bool => $job->lotId === $lot->id);
        $this->stripe->grantsFail = false;
        app()->call([new MirrorCreditGrantJob($lot->id), 'handle']);
        app()->call([new MirrorCreditGrantJob($lot->id), 'handle']);

        $this->assertCount(1, $this->stripe->grants);
        $this->assertSame('credgr_1', $lot->refresh()->stripe_credit_grant_id);
    }

    public function test_live_credits_the_team_grants_reach_stripe_as_promotional_and_test_ones_do_not(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);

        resolve(GrantCreditsAction::class)->execute($tenant, 500, null, 'admin', 'panel-1', 'Goodwill');
        resolve(GrantCreditsAction::class)->execute($tenant, 500, null, 'admin', 'panel-2', 'Testing', environment: 'test');

        $this->assertSame([['credits' => 500, 'category' => 'promotional']], array_map(static fn (array $grant): array => ['credits' => $grant['credits'], 'category' => $grant['category']], $this->stripe->grants));
    }
}
