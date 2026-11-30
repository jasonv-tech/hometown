<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\JobPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Override;
use Tests\TestCase;

/**
 * Job photos upload from the app, not only the admin portal: a photo taken on a job survives a new phone like every
 * other piece of data.
 */
final class AppJobPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    private AppJob $job;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->contractor = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('o').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $this->job = AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => '11111111-1111-4111-8111-111111111111',
            'service_title' => 'Punch list unit 82',
            'status' => 'scheduled',
            'updated_at_ms' => 1,
        ]);
    }

    public function test_a_photo_taken_on_a_job_reaches_the_cloud(): void
    {
        Sanctum::actingAs($this->contractor);

        $res = $this->postJson("/api/jobs/{$this->job->client_id}/photos", [
            'file' => UploadedFile::fake()->image('before.jpg', 800, 600),
            'kind' => 'before',
        ])->assertCreated();

        $photo = JobPhoto::where('subject_id', $this->job->id)->firstOrFail();
        $this->assertSame(AppJob::class, $photo->subject_type);
        $this->assertSame('before', $photo->kind->value);

        // The bytes actually landed, $file->store() silently writes a bogus '0' path on this server, which is what this
        // guards.
        Storage::disk('public')->assertExists($photo->path);
        $this->assertNotSame('0', $photo->path);
        $this->assertStringContainsString('job-photos/', (string) $photo->path);
        $this->assertNotEmpty($res->json('data.url'));
    }

    public function test_photos_ride_the_sync_so_a_new_phone_sees_them(): void
    {
        Sanctum::actingAs($this->contractor);
        $this->postJson("/api/jobs/{$this->job->client_id}/photos", [
            'file' => UploadedFile::fake()->image('after.jpg'),
        ])->assertCreated();

        $row = collect($this->arr($this->getJson('/api/jobs?since=0')->assertOk()->json('data')))
            ->firstWhere('client_id', $this->job->client_id);

        $this->assertNotNull($row);
        $this->assertCount(1, $this->arr(data_get($row, 'photos')));
        $this->assertNotEmpty(data_get(data_get($row, 'photos'), '0.url'));
    }

    public function test_another_contractor_cannot_touch_the_photos(): void
    {
        $intruder = User::create([
            'first_name' => 'Nosy', 'email' => uniqid('n').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'is_contractor' => true,
        ]);
        Sanctum::actingAs($intruder);

        $this->postJson("/api/jobs/{$this->job->client_id}/photos", [
            'file' => UploadedFile::fake()->image('x.jpg'),
        ])->assertNotFound();

        $this->getJson("/api/jobs/{$this->job->client_id}/photos")->assertNotFound();
    }

    public function test_deleting_a_photo_removes_the_file_too(): void
    {
        Sanctum::actingAs($this->contractor);
        $this->postJson("/api/jobs/{$this->job->client_id}/photos", [
            'file' => UploadedFile::fake()->image('gone.jpg'),
        ])->assertCreated();

        $photo = JobPhoto::where('subject_id', $this->job->id)->firstOrFail();
        $this->deleteJson("/api/jobs/{$this->job->client_id}/photos/{$photo->id}")
            ->assertOk();

        Storage::disk('public')->assertMissing($photo->path);
        $this->assertNull(JobPhoto::find($photo->id));
    }

    public function test_a_non_image_is_rejected(): void
    {
        Sanctum::actingAs($this->contractor);

        $this->postJson("/api/jobs/{$this->job->client_id}/photos", [
            'file' => UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf'),
        ])->assertStatus(422);
    }
}
