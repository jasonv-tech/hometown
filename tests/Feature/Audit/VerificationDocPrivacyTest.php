<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\ContractorVerificationDocument;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\TestCase;

final class VerificationDocPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $permission = Permission::create(['name' => 'contractors.approve', 'slug' => 'contractors.approve']);
        $adminRole->permissions()->attach($permission->id);
    }

    public function test_upload_stores_on_private_disk_and_returns_authenticated_preview_url(): void
    {
        $contractor = $this->makeContractor();

        $response = $this->actingAs($contractor)->post('/portal/contractor/api/verification/upload', [
            'type' => 'id_front',
            'file' => UploadedFile::fake()->image('license.jpg'),
        ]);

        $response->assertCreated();

        $doc = ContractorVerificationDocument::where('user_id', $contractor->id)->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);
        Storage::disk('public')->assertMissing($doc->file_path);

        $previewUrl = $response->json('document.preview_url');
        $this->assertSame(route('portal.contractor.verification.file', $doc), $previewUrl);
        $this->assertStringNotContainsString('/storage/', $previewUrl);
    }

    public function test_index_payload_no_longer_emits_public_storage_urls(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor);

        $response = $this->actingAs($contractor)->getJson('/portal/contractor/verification');

        $response->assertOk();

        $previewUrl = $response->json('documents.0.preview_url');
        $this->assertSame(route('portal.contractor.verification.file', $doc), $previewUrl);
        $this->assertStringNotContainsString('/storage/', $previewUrl);
    }

    public function test_owner_can_preview_own_document(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor);

        $this->actingAs($contractor)
            ->get(route('portal.contractor.verification.file', $doc))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');
    }

    public function test_other_contractor_cannot_preview_document(): void
    {
        $owner = $this->makeContractor();
        $other = $this->makeContractor();
        $doc = $this->makeDocument($owner);

        $this->actingAs($other)
            ->get(route('portal.contractor.verification.file', $doc))
            ->assertForbidden();
    }

    public function test_guest_cannot_preview_document(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor);

        $this->get(route('portal.contractor.verification.file', $doc))->assertRedirect();
    }

    public function test_legacy_public_disk_file_still_served_through_authenticated_route(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor, disk: 'public');

        $this->actingAs($contractor)
            ->get(route('portal.contractor.verification.file', $doc))
            ->assertOk();
    }

    public function test_admin_with_permission_can_view_document(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor);
        $admin = $this->makeAdmin('admin');

        $this->actingAs($admin)
            ->get(route('admin.v2.verifications.document', [$contractor, $doc]))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');
    }

    public function test_admin_without_permission_cannot_view_document(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor);
        $admin = $this->makeAdmin('sales_rep');

        $this->actingAs($admin)
            ->get(route('admin.v2.verifications.document', [$contractor, $doc]))
            ->assertForbidden();
    }

    public function test_admin_route_404s_when_document_belongs_to_another_contractor(): void
    {
        $owner = $this->makeContractor();
        $other = $this->makeContractor();
        $doc = $this->makeDocument($owner);
        $admin = $this->makeAdmin('admin');

        $this->actingAs($admin)
            ->get(route('admin.v2.verifications.document', [$other, $doc]))
            ->assertNotFound();
    }

    public function test_admin_detail_payload_uses_authenticated_document_route(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor);
        $admin = $this->makeAdmin('admin');

        $response = $this->actingAs($admin)->get(route('admin.v2.verifications.show', $contractor));

        $response->assertOk();

        $previewUrl = data_get($response->viewData('page'), 'props.documents.0.preview_url');
        $this->assertSame(route('admin.v2.verifications.document', [$contractor, $doc]), $previewUrl);
        $this->assertStringNotContainsString('/storage/', $previewUrl);
    }

    public function test_withdraw_deletes_file_from_private_disk(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor);

        $this->actingAs($contractor)
            ->deleteJson('/portal/contractor/api/verification/'.$doc->id)
            ->assertOk();

        Storage::disk('local')->assertMissing($doc->file_path);
        $this->assertDatabaseMissing('contractor_verification_documents', ['id' => $doc->id]);
    }

    public function test_withdraw_deletes_legacy_file_from_public_disk(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor, disk: 'public');

        $this->actingAs($contractor)
            ->deleteJson('/portal/contractor/api/verification/'.$doc->id)
            ->assertOk();

        Storage::disk('public')->assertMissing($doc->file_path);
    }

    public function test_admin_upload_for_contractor_stores_on_private_disk(): void
    {
        $contractor = $this->makeContractor();
        $admin = $this->makeAdmin('admin');

        $this->actingAs($admin)
            ->post(route('admin.v2.verifications.upload', $contractor), [
                'type' => 'business_license',
                'file' => UploadedFile::fake()->image('scan.jpg'),
            ])
            ->assertRedirect();

        $doc = ContractorVerificationDocument::where('user_id', $contractor->id)->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);
        Storage::disk('public')->assertMissing($doc->file_path);
    }

    public function test_relocate_command_moves_legacy_files_and_is_idempotent(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor, disk: 'public');

        $this->command('verification:relocate-documents')->assertExitCode(0);

        Storage::disk('local')->assertExists($doc->file_path);
        Storage::disk('public')->assertMissing($doc->file_path);
        $this->assertSame($doc->file_path, $doc->refresh()->file_path);
        $this->assertSame('fake-image-bytes', Storage::disk('local')->get($doc->file_path));

        $this->command('verification:relocate-documents')->assertExitCode(0);
        Storage::disk('local')->assertExists($doc->file_path);
    }

    public function test_relocate_command_dry_run_moves_nothing(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor, disk: 'public');

        $this->command('verification:relocate-documents', ['--dry-run' => true])->assertExitCode(0);

        Storage::disk('public')->assertExists($doc->file_path);
        Storage::disk('local')->assertMissing($doc->file_path);
    }

    public function test_relocate_command_deletes_public_duplicate_when_local_copy_exists(): void
    {
        $contractor = $this->makeContractor();
        $doc = $this->makeDocument($contractor, disk: 'local');
        Storage::disk('public')->put($doc->file_path, 'stale-copy');

        $this->command('verification:relocate-documents')->assertExitCode(0);

        Storage::disk('public')->assertMissing($doc->file_path);
        $this->assertSame('fake-image-bytes', Storage::disk('local')->get($doc->file_path));
    }

    private function makeContractor(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'Pro',
            'last_name' => 'User'.$this->seq,
            'email' => 'pro'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
            'is_contractor' => true,
        ]);
    }

    private function makeAdmin(string $role = 'admin'): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'Admin',
            'last_name' => 'User'.$this->seq,
            'email' => 'admin'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeDocument(User $contractor, string $disk = 'local'): ContractorVerificationDocument
    {
        $this->seq++;
        $path = "verification/{$contractor->id}/doc{$this->seq}.jpg";
        Storage::disk($disk)->put($path, 'fake-image-bytes');

        return ContractorVerificationDocument::create([
            'user_id' => $contractor->id,
            'type' => ContractorVerificationDocument::TYPE_ID_FRONT,
            'file_path' => $path,
            'original_name' => 'license.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 16,
            'status' => ContractorVerificationDocument::STATUS_PENDING,
            'uploaded_at' => now(),
        ]);
    }
}
