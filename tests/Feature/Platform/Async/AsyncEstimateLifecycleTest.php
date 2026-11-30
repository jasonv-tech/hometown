<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Async;

use App\Actions\Credits\ReleaseCreditHoldAction;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLedgerEntry;
use App\Services\Platform\PendingPhotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** mode async: 202 processing with the credits held, then the job prices it and charges, or fails it and gives them back. */
final class AsyncEstimateLifecycleTest extends TestCase
{
    use AsyncHelpers;
    use PlatformHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_the_request_holds_the_credits_and_the_job_charges_them_once_priced(): void
    {
        $this->fakeQueue();
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);

        $accepted = $this->estimate($secret, ['mode' => 'async', 'region' => 'US-MS', 'locale' => 'es-MX', 'metadata' => ['order_ref' => 'A-7']])->assertStatus(202)
            ->assertHeader('X-Credits-Held', '10')->assertHeaderMissing('X-Credits-Used')
            ->assertJsonPath('status', 'processing')->assertJsonPath('price', null)->assertJsonPath('metadata.order_ref', 'A-7')
            ->assertJsonPath('usage', ['model_calls' => 0, 'credits' => 0]);
        $id = $this->str($accepted->json('id'));
        $this->assertSame(90, $tenant->creditBalance(), 'held, not spent');
        $this->assertSame(0, CreditLedgerEntry::query()->where('kind', 'consumption')->count());
        $this->api('GET', "estimates/{$id}", $secret)->assertOk()->assertJsonPath('status', 'processing');

        $job = $this->runQueuedEstimate();

        $this->assertSame([$tenant->id, 'ai'], [$job->tenantId, $job->queue]);
        $this->api('GET', "estimates/{$id}", $secret)->assertOk()->assertJsonPath('status', 'priced')->assertJsonPath('usage.credits', 10)
            ->assertJsonPath('price.min_cents', 103680)->assertJsonMissingPath('error');
        $this->assertSame('US-MS', $this->asked()->lastProfile()->regionCode);
        $this->assertSame(90, $tenant->creditBalance());
        $this->assertSame([-10], CreditLedgerEntry::query()->where('kind', 'consumption')->pluck('delta_credits')->all());
        $this->assertInstanceOf(Carbon::class, CreditHold::query()->sole()->settled_at);
        $this->assertSame(10, ApiRequest::query()->where('route', 'v1/estimates')->sole()->credits_charged, 'usage and the spend rule see what the job charged');
    }

    public function test_a_job_run_before_its_request_was_metered_still_counts_its_credits(): void
    {
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);

        $this->estimate($secret, ['mode' => 'async'])->assertStatus(202);

        $this->assertSame(10, ApiRequest::query()->sole()->credits_charged);
        $this->api('GET', 'usage?group_by=route', $secret)->assertJsonPath('data.0.credits', 10);
    }

    public function test_a_hold_given_back_before_the_job_settles_fails_the_estimate_instead_of_pricing_it_free(): void
    {
        $this->fakeQueue();
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);
        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));
        resolve(ReleaseCreditHoldAction::class)->execute(CreditHold::query()->sole());

        $this->runQueuedEstimate();

        $this->api('GET', "estimates/{$id}", $secret)->assertJsonPath('status', 'failed')->assertJsonPath('error.code', 'model_unavailable');
        $this->assertSame(100, $tenant->creditBalance());
        $this->assertSame(0, CreditLedgerEntry::query()->where('kind', 'consumption')->count());
    }

    public function test_an_estimator_that_does_not_answer_fails_the_estimate_and_gives_the_credits_back(): void
    {
        $this->estimator('failed');
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);

        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->assertStatus(202)->json('id'));

        $this->api('GET', "estimates/{$id}", $secret)->assertOk()->assertJsonPath('status', 'failed')->assertJsonPath('error.code', 'model_unavailable')
            ->assertJsonPath('usage.credits', 0);
        $this->assertSame(100, $tenant->creditBalance());
        $this->assertInstanceOf(Carbon::class, CreditHold::query()->sole()->released_at);
    }

    public function test_an_estimator_that_breaks_or_a_region_not_priced_fail_with_their_code(): void
    {
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);

        $this->estimator('throws');
        $broken = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));
        $this->estimator('region');
        $region = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));

        $this->api('GET', "estimates/{$broken}", $secret)->assertJsonPath('status', 'failed')->assertJsonPath('error.code', 'internal_error');
        $this->api('GET', "estimates/{$region}", $secret)->assertJsonPath('error.code', 'unsupported_in_region')->assertJsonPath('error.detail', 'This job is not priced in US-MS yet. Nothing was charged.');
        $this->assertSame(100, $tenant->creditBalance());
    }

    public function test_an_estimate_still_processing_when_its_hold_expires_fails_and_a_late_job_does_not_charge(): void
    {
        $this->fakeQueue();
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);
        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));

        $this->travel(5)->minutes();
        $this->command('platform:release-stale-holds')->assertSuccessful()->execute();
        $this->assertSame(90, $tenant->creditBalance(), 'an async hold outlives the three minutes of a request');

        $this->travel(11)->minutes();
        $this->command('platform:release-stale-holds')->assertSuccessful()->execute();
        $this->api('GET', "estimates/{$id}", $secret)->assertJsonPath('status', 'failed')->assertJsonPath('error.code', 'model_unavailable');
        $this->assertSame(100, $tenant->creditBalance());

        $this->runQueuedEstimate();

        $this->api('GET', "estimates/{$id}", $secret)->assertJsonPath('status', 'failed');
        $this->assertSame(100, $tenant->creditBalance());
        $this->assertSame([], $this->asked()->asked, 'a job whose estimate already failed never asks the model');
    }

    public function test_photos_wait_encrypted_for_the_job_and_are_gone_after_it(): void
    {
        $this->fakeQueue();
        Storage::fake('local');
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $id = $this->str($this->estimate($secret, ['mode' => 'async', 'input' => ['images' => [['data' => $png]]]])->assertStatus(202)->assertHeader('X-Credits-Held', '25')->json('id'));

        $stored = Storage::disk('local')->files('platform/pending-photos/'.$id);
        $this->assertSame(['platform/pending-photos/'.$id.'/0'], $stored);
        $this->assertStringNotContainsString($png, (string) Storage::disk('local')->get('platform/pending-photos/'.$id.'/0'));
        $this->runQueuedEstimate();
        $this->assertSame(['data:image/png;base64,'.$png], $this->asked()->lastRequest()->images);
        $this->assertSame([], resolve(PendingPhotos::class)->waiting());
        $this->assertSame(75, $tenant->creditBalance());
    }

    public function test_deleting_an_estimate_still_processing_gives_its_credits_back_when_the_job_runs(): void
    {
        $this->fakeQueue();
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);
        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));

        $this->api('DELETE', "estimates/{$id}", $secret)->assertNoContent();
        $this->runQueuedEstimate();

        $this->assertSame(0, ApiEstimate::withoutGlobalScopes()->withTrashed()->count());
        $this->assertSame(100, $tenant->creditBalance());
        $this->assertSame([], $this->asked()->asked);
    }

    public function test_mode_is_sync_or_async(): void
    {
        [, $secret] = $this->key($this->tenant());

        $this->estimate($secret, ['mode' => 'later'])->assertStatus(422)->assertJsonPath('errors.0.param', 'mode')->assertJsonPath('errors.0.detail', 'mode is sync or async.');
    }
}
