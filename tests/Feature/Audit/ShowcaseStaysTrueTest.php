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
use Override;
use Tests\TestCase;

/**
 * What is on the wall has to still be true. Publishing is a snapshot on purpose, a price edited months later must not
 * rewrite what a stranger already saw, but the snapshot was never revalidated either, and those are different things.
 * More in docs/internal/audit/ShowcaseStaysTrueTest.md.
 */
final class ShowcaseStaysTrueTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_the_wall_is_showing_it_to_begin_with(): void
    {
        $this->published();

        $this->assertCount(1, $this->wall(), 'nothing below proves anything without this');
    }

    public function test_a_job_whose_photos_were_deleted_leaves_the_wall(): void
    {
        $job = $this->published();
        JobPhoto::where('subject_id', $job->id)->delete();

        $this->assertCount(
            0,
            $this->wall(),
            'the wall kept a published job with no pictures: a grey box with a price under it',
        );
    }

    public function test_losing_only_the_after_shot_is_enough_to_come_down(): void
    {
        $job = $this->published();
        JobPhoto::where('subject_id', $job->id)->where('kind', 'after')->delete();

        $this->assertCount(0, $this->wall(), 'a before-and-after with no after is not one');
    }

    public function test_work_dragged_back_to_unfinished_is_not_finished_work(): void
    {
        $job = $this->published();
        $job->forceFill(['status' => 'in_progress'])->save();

        $this->assertCount(0, $this->wall());
    }

    /**
     * The counterpart, and the one it would be easy to break: editing anything
     * else about a job must not knock it off the wall.
     */
    public function test_editing_the_price_afterwards_leaves_it_up(): void
    {
        $job = $this->published();
        $job->forceFill(['labor_total' => 9999])->save();

        $wall = $this->wall();
        $this->assertCount(1, $wall);
        $this->assertEquals(
            2600,
            data_get($wall, '0.price'),
            'the snapshot must still be a snapshot: a later edit cannot rewrite '
            .'what a stranger already read',
        );
    }

    /**
     * Deleting a photo has to take its public copy with it, or the bytes
     * outlive both the photo and the job.
     */
    public function test_deleting_a_photo_removes_the_copy_the_public_could_reach(): void
    {
        $job = $this->published();
        $photo = JobPhoto::where('subject_id', $job->id)->where('kind', 'after')->firstOrFail();
        $copy = $photo->showcase_path;

        $this->assertNotNull($copy);
        $this->assertTrue(Storage::disk('public')->exists($copy));

        $this->actingAs($this->present($job->user))
            ->deleteJson("/api/jobs/{$job->client_id}/photos/{$photo->id}")
            ->assertOk();

        $this->assertFalse(
            Storage::disk('public')->exists($copy),
            'the deleted photo is still readable at its showcase path',
        );
    }

    /** @param  array<string, mixed>  $overrides */
    private function published(array $overrides = []): AppJob
    {
        $owner = User::factory()->create(['is_contractor' => true]);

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
            Storage::disk('public')->put($path, "pixels {$kind}");
            JobPhoto::create([
                'subject_type' => AppJob::class, 'subject_id' => $job->id,
                'kind' => $kind, 'path' => $path, 'disk' => 'public',
                'mime' => 'image/jpeg', 'bytes' => 2048,
                'uploaded_by_user_id' => $owner->id,
            ]);
        }

        return resolve(JobShowcase::class)->publish($job->refresh());
    }

    /** @return array<string, mixed> */
    private function wall(): array
    {
        return Typed::keyed($this->getJson('/api/public/showcase')->assertOk()->json('data'));
    }
}
