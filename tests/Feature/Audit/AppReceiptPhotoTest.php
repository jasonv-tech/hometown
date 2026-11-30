<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppReceipt;
use App\Models\JobPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Override;
use Tests\TestCase;

/**
 * A receipt's numbers synced while its photo stayed on the phone, so a new
 * device restored the deduction without the proof behind it.
 */
final class AppReceiptPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    private AppReceipt $receipt;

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
        $this->receipt = AppReceipt::create([
            'user_id' => $this->contractor->id,
            'client_id' => '22222222-2222-4222-8222-222222222222',
            'vendor' => 'Home Depot',
            'total_cents' => 8412,
            'updated_at_ms' => 1,
        ]);
    }

    public function test_the_proof_behind_a_deduction_reaches_the_cloud(): void
    {
        Sanctum::actingAs($this->contractor);

        $res = $this->postJson("/api/receipts/{$this->receipt->client_id}/photo", [
            'file' => UploadedFile::fake()->image('receipt.jpg', 900, 1400),
        ])->assertCreated();

        $photo = JobPhoto::where('subject_id', $this->receipt->id)
            ->where('subject_type', AppReceipt::class)
            ->firstOrFail();

        Storage::disk('public')->assertExists($photo->path);
        $this->assertNotSame('0', $photo->path);
        $this->assertNotEmpty($res->json('data.url'));
    }

    public function test_a_new_phone_gets_the_photo_back_with_the_receipt(): void
    {
        Sanctum::actingAs($this->contractor);
        $this->postJson("/api/receipts/{$this->receipt->client_id}/photo", [
            'file' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertCreated();

        $row = collect($this->arr($this->getJson('/api/sync/all?since=0')->assertOk()->json('data.receipts')))
            ->firstWhere('client_id', $this->receipt->client_id);

        $this->assertNotNull($row);
        $this->assertNotEmpty(data_get($row, 'photo_url'));
    }

    public function test_a_receipt_without_a_photo_reports_none(): void
    {
        Sanctum::actingAs($this->contractor);

        $row = collect($this->arr($this->getJson('/api/sync/all?since=0')->assertOk()->json('data.receipts')))
            ->firstWhere('client_id', $this->receipt->client_id);

        $this->assertNull(data_get($row, 'photo_url'));
    }

    public function test_reshooting_a_receipt_leaves_only_the_new_photo(): void
    {
        Sanctum::actingAs($this->contractor);
        $this->postJson("/api/receipts/{$this->receipt->client_id}/photo", [
            'file' => UploadedFile::fake()->image('blurry.jpg'),
        ])->assertCreated();
        $first = JobPhoto::where('subject_id', $this->receipt->id)->firstOrFail();

        $this->postJson("/api/receipts/{$this->receipt->client_id}/photo", [
            'file' => UploadedFile::fake()->image('sharp.jpg'),
        ])->assertCreated();

        $this->assertNull(JobPhoto::find($first->id));
        Storage::disk('public')->assertMissing($first->path);
        $this->assertSame(1, JobPhoto::where('subject_id', $this->receipt->id)
            ->where('subject_type', AppReceipt::class)->count());
    }

    public function test_another_contractor_cannot_touch_the_photo(): void
    {
        $intruder = User::create([
            'first_name' => 'Nosy', 'email' => uniqid('n').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'is_contractor' => true,
        ]);
        Sanctum::actingAs($intruder);

        $this->postJson("/api/receipts/{$this->receipt->client_id}/photo", [
            'file' => UploadedFile::fake()->image('x.jpg'),
        ])->assertNotFound();

        $this->deleteJson("/api/receipts/{$this->receipt->client_id}/photo")
            ->assertNotFound();
    }

    public function test_a_non_image_is_rejected(): void
    {
        Sanctum::actingAs($this->contractor);

        $this->postJson("/api/receipts/{$this->receipt->client_id}/photo", [
            'file' => UploadedFile::fake()->create('note.txt', 10, 'text/plain'),
        ])->assertStatus(422);
    }
}
