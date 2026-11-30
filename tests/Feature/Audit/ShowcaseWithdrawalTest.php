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
 * Taking work off the wall has to actually take it off. withdraw() set three columns to null and touched nothing else,
 * so the image bytes stayed on the public disk, no auth, no signature, no expiry. More in
 * docs/internal/audit/ShowcaseWithdrawalTest.md.
 */
final class ShowcaseWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_the_wall_serves_a_copy_and_not_the_contractors_own_file(): void
    {
        $job = $this->jobReadyToShow();
        $showcase = resolve(JobShowcase::class);
        $showcase->publish($job);

        $payload = $showcase->publicPayload($this->reloaded($job));
        $shown = data_get($payload, 'before.0.url');

        foreach (JobPhoto::all() as $photo) {
            $this->assertStringNotContainsString(
                $photo->path,
                Typed::string($shown),
                "the wall handed out the path the contractor's own app renders from",
            );
            $this->assertNotNull($photo->showcase_path, 'publishing wrote no public copy');
            $this->assertTrue(Storage::disk('public')->exists($photo->showcase_path));
        }
    }

    public function test_withdrawing_removes_the_bytes_the_public_could_reach(): void
    {
        $job = $this->jobReadyToShow();
        $showcase = resolve(JobShowcase::class);
        $showcase->publish($job);

        $published = JobPhoto::pluck('showcase_path')->filter()->map(Typed::string(...))->all();
        $this->assertCount(2, $published, 'nothing was published, so nothing proves it was removed');

        $showcase->withdraw($this->reloaded($job));

        foreach ($published as $path) {
            $this->assertFalse(
                Storage::disk('public')->exists($path),
                "withdrawn work still answers at {$path}",
            );
        }

        $this->assertSame(
            0,
            JobPhoto::whereNotNull('showcase_path')->count(),
            'the rows still point at files that are gone',
        );
    }

    public function test_withdrawing_leaves_the_contractors_own_photos_alone(): void
    {
        $job = $this->jobReadyToShow();
        $originals = JobPhoto::pluck('path')->map(Typed::string(...))->all();

        $showcase = resolve(JobShowcase::class);
        $showcase->publish($job);
        $showcase->withdraw($this->reloaded($job));

        foreach ($originals as $path) {
            $this->assertTrue(
                Storage::disk('public')->exists($path),
                "taking the job off the wall destroyed the contractor's own photo at {$path}",
            );
        }

        $this->assertSame(2, JobPhoto::count(), 'the photo rows themselves must survive');
    }

    public function test_publishing_again_puts_it_back(): void
    {
        $job = $this->jobReadyToShow();
        $showcase = resolve(JobShowcase::class);

        $showcase->publish($job);
        $showcase->withdraw($this->reloaded($job));
        $showcase->publish($this->reloaded($job));

        $paths = JobPhoto::pluck('showcase_path')->filter();
        $this->assertCount(2, $paths);

        foreach ($paths as $path) {
            $this->assertTrue(Storage::disk('public')->exists(Typed::string($path)));
        }
    }

    /**
     * A withdrawal that cannot delete a file, already gone, permissions, whatever a real disk does, must still take the
     * job off the wall. The failure mode to avoid is a contractor pressing the button, seeing an error, and the job
     * staying visible.
     */
    public function test_a_file_that_will_not_delete_does_not_keep_the_job_published(): void
    {
        $job = $this->jobReadyToShow();
        $showcase = resolve(JobShowcase::class);
        $showcase->publish($job);

        foreach (JobPhoto::pluck('showcase_path')->filter() as $path) {
            // vanished without notice
            Storage::disk('public')->delete(Typed::string($path));
        }

        $showcase->withdraw($this->reloaded($job));

        $this->assertNull($job->refresh()->showcased_at);
        $this->assertSame(0, JobPhoto::whereNotNull('showcase_path')->count());
    }

    private function jobReadyToShow(): AppJob
    {
        $owner = User::factory()->create(['is_contractor' => true]);

        $job = AppJob::create([
            'user_id' => $owner->id,
            'client_id' => (string) Str::uuid(),
            'status' => 'completed',
            'service_title' => '100 ft cedar privacy fence',
            'address' => '3942 Promenade Pkwy, Diberville, MS 39564, USA',
            'labor_total' => 1650,
            'materials_total' => 950,
            'completed_at' => now()->subDay(),
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        foreach (['before', 'after'] as $kind) {
            $path = "job-photos/2026/08/{$kind}-{$job->id}.jpg";
            Storage::disk('public')->put($path, "pixels for the {$kind} shot");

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
