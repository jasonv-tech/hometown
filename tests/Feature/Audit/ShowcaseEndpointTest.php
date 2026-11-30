<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\JobPhoto;
use App\Models\User;
use App\Services\App\JobShowcase;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The showcase over the wire. JobShowcaseTest covers what may be shown; this covers who may show it and what the open
 * internet gets back.
 */
final class ShowcaseEndpointTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Publishing copies the image bytes to a public-only path, and the
        // wall only shows work that has one, so these have to be real files.
        Storage::fake('public');
    }

    // Publishing

    public function test_a_contractor_shows_their_own_finished_job(): void
    {
        $owner = $this->contractor();
        $job = $this->readyJob($owner);

        $this->actingAs($owner)
            ->postJson("/api/jobs/{$job->client_id}/showcase")
            ->assertOk()
            ->assertJsonPath('data.state', 'MS')
            ->assertJsonPath('data.price', 2600);

        $this->assertNotNull($job->refresh()->showcased_at);
    }

    public function test_the_check_says_what_is_missing_before_they_tap(): void
    {
        $owner = $this->contractor();
        $job = AppJob::create([
            'user_id' => $owner->id,
            'client_id' => (string) Str::uuid(),
            'status' => 'in_progress',
            'service_title' => 'Deck repair',
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        $this->actingAs($owner)
            ->getJson("/api/jobs/{$job->client_id}/showcase")
            ->assertOk()
            ->assertJsonPath('data.can_show', false)
            ->assertJsonPath('data.blocked_because', 'Finish the job first.');
    }

    public function test_a_job_that_does_not_qualify_is_refused_with_the_reason(): void
    {
        $owner = $this->contractor();
        $job = $this->readyJob($owner, ['status' => 'in_progress']);

        $this->actingAs($owner)
            ->postJson("/api/jobs/{$job->client_id}/showcase")
            ->assertStatus(422)
            ->assertJsonPath('error', 'Finish the job first.');

        $this->assertNull($job->refresh()->showcased_at);
    }

    public function test_nobody_publishes_somebody_elses_work(): void
    {
        $owner = $this->contractor();
        $job = $this->readyJob($owner);

        $this->actingAs($this->contractor())
            ->postJson("/api/jobs/{$job->client_id}/showcase")
            ->assertNotFound();

        $this->assertNull($job->refresh()->showcased_at);
    }

    public function test_the_contractor_can_take_it_back_down(): void
    {
        $owner = $this->contractor();
        $job = $this->readyJob($owner);
        resolve(JobShowcase::class)->publish($job);

        $this->actingAs($owner)
            ->deleteJson("/api/jobs/{$job->client_id}/showcase")
            ->assertOk();

        $this->assertNull($job->refresh()->showcased_at);
    }

    public function test_a_stranger_cannot_publish_anything(): void
    {
        $job = $this->readyJob($this->contractor());

        $this->postJson("/api/jobs/{$job->client_id}/showcase")->assertUnauthorized();
    }

    // The public wall

    public function test_the_wall_is_open_and_shows_only_published_work(): void
    {
        $owner = $this->contractor();
        resolve(JobShowcase::class)->publish($this->readyJob($owner));
        $this->readyJob($owner, ['service_title' => 'Private deck repair']);

        $body = $this->getJson('/api/public/showcase')->assertOk()->json();

        $this->assertCount(1, $this->arr(data_get($body, 'data')));
        $this->assertSame('100 ft cedar privacy fence', data_get(data_get($body, 'data'), '0.service'));
        $this->assertStringNotContainsString('Private deck repair', (string) json_encode($body));
    }

    public function test_the_wall_never_carries_a_customers_address(): void
    {
        resolve(JobShowcase::class)->publish($this->readyJob($this->contractor()));

        $body = json_encode($this->getJson('/api/public/showcase')->assertOk()->json());

        foreach (['Promenade', '39564', 'Diberville', 'address', 'user_id', 'client_id'] as $leak) {
            $this->assertStringNotContainsString($leak, (string) $body, "the wall leaked {$leak}");
        }
    }

    public function test_it_can_be_filtered_to_one_state(): void
    {
        $owner = $this->contractor();
        $showcase = resolve(JobShowcase::class);
        $showcase->publish($this->readyJob($owner));
        $showcase->publish($this->readyJob($owner, [
            'service_title' => 'Austin fence',
            'address' => '500 Congress Ave, Austin, TX 78701',
        ]));

        $body = $this->getJson('/api/public/showcase?state=TX')->assertOk()->json();

        $this->assertCount(1, $this->arr(data_get($body, 'data')));
        $this->assertSame('Austin fence', data_get(data_get($body, 'data'), '0.service'));
        $this->assertSame(['MS', 'TX'], data_get($body, 'meta.states'));
    }

    public function test_a_nonsense_filter_is_ignored_rather_than_obeyed(): void
    {
        resolve(JobShowcase::class)->publish($this->readyJob($this->contractor()));

        $body = $this->getJson("/api/public/showcase?state=' OR 1=1 --")->assertOk()->json();

        $this->assertCount(1, $this->arr(data_get($body, 'data')));
        $this->assertNull(data_get($body, 'meta.state'));
    }

    public function test_withdrawn_work_leaves_the_wall(): void
    {
        $owner = $this->contractor();
        $job = $this->readyJob($owner);
        $showcase = resolve(JobShowcase::class);
        $showcase->publish($job);
        $showcase->withdraw($job);

        $this->assertCount(0, $this->arr($this->getJson('/api/public/showcase')->assertOk()->json('data')));
    }

    // Who stays on the wall

    public static function ownersWhoShouldVanish(): Iterator
    {
        yield 'suspended' => [['contractor_account_status' => 'suspended']];
        yield 'deactivated' => [['is_active' => false]];
    }

    /**
     * Publishing wrote a column and nothing ever read the owner again, so a suspended contractor stayed on the
     * company's front page, and a deleted one stayed there with no takedown button left to press.
     *
     * @param  array<string, mixed>  $state
     */
    #[DataProvider('ownersWhoShouldVanish')]
    public function test_work_from_an_account_we_would_not_show_leaves_the_wall(array $state): void
    {
        $owner = $this->contractor();
        resolve(JobShowcase::class)->publish($this->readyJob($owner));
        $this->assertCount(1, $this->arr($this->getJson('/api/public/showcase')->json('data')));

        $owner->forceFill($state)->save();

        $this->assertCount(0, $this->arr($this->getJson('/api/public/showcase')->json('data')));
    }

    public function test_a_deleted_account_takes_its_work_with_it(): void
    {
        $owner = $this->contractor();
        resolve(JobShowcase::class)->publish($this->readyJob($owner));

        $owner->delete();

        $this->assertCount(0, $this->arr($this->getJson('/api/public/showcase')->json('data')));
    }

    /**
     * One account could fill all 24 slots, and re-publishing an already published job just bumped it back to the top, a
     * cron away from a permanent billboard.
     */
    public function test_no_single_contractor_owns_the_wall(): void
    {
        $hog = $this->contractor();
        $showcase = resolve(JobShowcase::class);
        foreach (range(1, 8) as $i) {
            $showcase->publish($this->readyJob($hog, ['service_title' => "Fence {$i}"]));
        }

        $other = $this->contractor();
        $showcase->publish($this->readyJob($other, ['service_title' => 'Somebody else']));

        $wall = $this->getJson('/api/public/showcase')->assertOk()->json('data');
        $titles = array_column($this->arr($wall), 'service');

        $this->assertContains('Somebody else', $titles, 'the wall was swallowed whole');
        $this->assertLessThanOrEqual(
            3,
            count(array_filter($titles, fn (mixed $t): bool => str_starts_with(Typed::string($t), 'Fence'))),
        );
    }

    /** ?state[]=MS is a validation error, not an unauthenticated 500 with a stack trace. */
    public function test_a_state_parameter_that_is_not_a_string_is_ignored(): void
    {
        resolve(JobShowcase::class)->publish($this->readyJob($this->contractor()));

        $this->getJson('/api/public/showcase?state[]=MS')
            ->assertOk()
            ->assertJsonPath('meta.state', null);
    }

    private function contractor(): User
    {
        return User::factory()->create(['is_contractor' => true]);
    }

    /**
     * @param  string[]  $overrides
     */
    private function readyJob(User $owner, array $overrides = []): AppJob
    {
        $job = AppJob::create(array_merge([
            'user_id' => $owner->id,
            'client_id' => (string) Str::uuid(),
            'status' => 'completed',
            'service_title' => '100 ft cedar privacy fence',
            'address' => '3942 Promenade Pkwy, Diberville, MS 39564, USA',
            'labor_total' => 1650,
            'materials_total' => 950,
            'completed_at' => now()->subDay(),
            'updated_at_ms' => 1_700_000_000_000,
        ], $overrides));

        foreach (['before', 'after'] as $kind) {
            $path = "job-photos/2026/08/{$kind}-{$job->id}.jpg";
            Storage::disk('public')->put($path, "pixels: {$kind}");

            JobPhoto::create([
                'subject_type' => AppJob::class,
                'subject_id' => $job->id,
                'kind' => $kind,
                'path' => $path,
                'disk' => 'public',
                'mime' => 'image/jpeg',
                'bytes' => 2048,
                'uploaded_by_user_id' => $owner->id,
            ]);
        }

        return $job->refresh();
    }
}
