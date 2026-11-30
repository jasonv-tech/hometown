<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\JobPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Before and after photos that upload, land in the database and serve at HTTP 200 also show up. More in
 * docs/internal/audit/JobPhotoSyncTest.md.
 */
final class JobPhotoSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_delta_sync_carries_a_jobs_photos(): void
    {
        $owner = User::factory()->create();
        $this->jobWithPhotos($owner);

        $photos = $this->actingAs($owner)
            ->getJson('/api/sync/all?since=0')
            ->assertOk()
            ->json('data.jobs.0.photos');

        $this->assertCount(
            2,
            $this->arr($photos),
            'the pull reported no photos, and the app deletes what the cloud says is gone',
        );
        $this->assertNotEmpty(data_get($photos, '0.url'));
    }

    /**
     * Before and after is the point of the feature, so the label survives the trip, not just the file.
     */
    public function test_before_and_after_survive_the_sync(): void
    {
        $owner = User::factory()->create();
        $this->jobWithPhotos($owner);

        $photos = $this->actingAs($owner)
            ->getJson('/api/sync/all?since=0')
            ->assertOk()
            ->json('data.jobs.0.photos');

        $this->assertSame(
            ['before', 'after'],
            array_column($this->arr($photos), 'kind'),
        );
    }

    /** The per-collection jobs endpoint always worked; it must keep working. */
    public function test_the_jobs_endpoint_carries_them_too(): void
    {
        $owner = User::factory()->create();
        $this->jobWithPhotos($owner);

        $this->actingAs($owner)
            ->getJson('/api/jobs?since=0')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.photos');
    }

    /**
     * A job that genuinely has no photos must still say so, or deleting one
     * from the web would never reach the phone.
     */
    public function test_a_job_with_no_photos_reports_an_empty_list(): void
    {
        $owner = User::factory()->create();
        AppJob::create([
            'user_id' => $owner->id,
            'client_id' => 'job-bare',
            'status' => 'pending',
            'service_title' => 'Fence repair',
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        $this->actingAs($owner)
            ->getJson('/api/sync/all?since=0')
            ->assertOk()
            ->assertJsonCount(0, 'data.jobs.0.photos');
    }

    public function test_one_contractors_photos_never_reach_another(): void
    {
        $owner = User::factory()->create();
        $this->jobWithPhotos($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->getJson('/api/sync/all?since=0')
            ->assertOk()
            ->assertJsonCount(0, 'data.jobs');
    }

    private function jobWithPhotos(User $owner, int $count = 2): AppJob
    {
        $job = AppJob::create([
            'user_id' => $owner->id,
            'client_id' => 'job-'.uniqid(),
            'status' => 'scheduled',
            'service_title' => 'Gutter cleaning',
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        foreach (range(1, $count) as $i) {
            JobPhoto::create([
                'subject_type' => AppJob::class,
                'subject_id' => $job->id,
                'kind' => $i === 1 ? 'before' : 'after',
                'path' => "job-photos/2026/08/photo-{$i}.jpg",
                'disk' => 'public',
                'mime' => 'image/jpeg',
                'bytes' => 1024,
                'uploaded_by_user_id' => $owner->id,
            ]);
        }

        return $job;
    }
}
