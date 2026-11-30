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
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class MobileKycSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $permission = Permission::create(['name' => 'contractors.approve', 'slug' => 'contractors.approve']);
        $adminRole->permissions()->attach($permission->id);
    }

    public function test_gallery_gif_and_bmp_portfolio_photos_are_accepted(): void
    {
        $user = $this->makeUser();

        $this->submit($user, [
            'portfolio' => [
                UploadedFile::fake()->image('work1.gif'),
                UploadedFile::fake()->image('work2.bmp'),
            ],
        ])->assertCreated();

        $this->assertSame(
            2,
            ContractorVerificationDocument::where('user_id', $user->id)
                ->where('type', ContractorVerificationDocument::TYPE_PORTFOLIO)
                ->count(),
        );
    }

    public function test_rejected_file_mid_batch_leaves_no_partial_documents(): void
    {
        $user = $this->makeUser();

        $this->submit($user, [
            'portfolio' => [
                UploadedFile::fake()->image('work1.jpg'),
                UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>'),
            ],
        ])->assertStatus(422);

        $this->assertSame(0, ContractorVerificationDocument::where('user_id', $user->id)->count());
        $this->assertSame(
            User::CONTRACTOR_VERIFICATION_STATUS_UNVERIFIED,
            $user->refresh()->contractor_verification_status,
        );
    }

    public function test_full_submit_creates_review_rows_and_stores_files(): void
    {
        $user = $this->makeUser();

        $this->submit($user, [
            'id_back' => UploadedFile::fake()->image('id_back.jpg'),
            'portfolio' => [
                UploadedFile::fake()->image('work1.jpg'),
                UploadedFile::fake()->image('work2.jpg'),
            ],
        ])->assertCreated();

        $docs = ContractorVerificationDocument::where('user_id', $user->id)->get();
        $this->assertCount(5, $docs);
        $this->assertEqualsCanonicalizing(
            ['id_front', 'id_back', 'selfie', 'portfolio', 'portfolio'],
            $docs->pluck('type')->all(),
        );

        foreach ($docs as $doc) {
            $this->assertSame(ContractorVerificationDocument::STATUS_PENDING, $doc->status);
            $this->assertNotNull($doc->uploaded_at);
            Storage::disk('local')->assertExists($doc->file_path);
        }
    }

    public function test_submitted_documents_reach_the_admin_review_queue(): void
    {
        $user = $this->makeUser();
        $this->submit($user, [
            'id_back' => UploadedFile::fake()->image('id_back.jpg'),
            'portfolio' => [UploadedFile::fake()->image('work1.jpg')],
        ])->assertCreated();

        $admin = $this->makeAdmin();

        $show = $this->actingAs($admin)->get(route('admin.v2.verifications.show', $user));
        $show->assertOk();

        $documents = data_get($show->viewData('page'), 'props.documents');
        $this->assertCount(4, $this->arr($documents));

        $doc = ContractorVerificationDocument::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.v2.verifications.document', [$user, $doc]))
            ->assertOk();
    }

    public function test_optional_documents_can_be_omitted(): void
    {
        $user = $this->makeUser();

        $this->submit($user)->assertCreated();

        $docs = ContractorVerificationDocument::where('user_id', $user->id)->get();
        $this->assertEqualsCanonicalizing(['id_front', 'selfie'], $docs->pluck('type')->all());
    }

    public function test_non_contractor_account_still_gets_201_with_rows(): void
    {
        $user = $this->makeUser(isContractor: false);

        $this->submit($user)->assertCreated();

        $this->assertSame(2, ContractorVerificationDocument::where('user_id', $user->id)->count());
    }

    public function test_submit_moves_user_into_under_review(): void
    {
        $user = $this->makeUser();

        $this->submit($user)->assertCreated();

        $user->refresh();
        $this->assertSame(User::CONTRACTOR_VERIFICATION_STATUS_UNDER_REVIEW, $user->contractor_verification_status);
        $this->assertNotNull($user->verification_submitted_at);
    }

    private function makeUser(bool $isContractor = true): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'Mobile',
            'last_name' => 'Pro'.$this->seq,
            'email' => 'mobile'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
            'is_contractor' => $isContractor,
        ]);
    }

    private function makeAdmin(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'Admin',
            'last_name' => 'User'.$this->seq,
            'email' => 'admin'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return TestResponse<Response>
     */
    private function submit(User $user, array $overrides = []): TestResponse
    {
        Sanctum::actingAs($user);

        return $this->post('/api/verification/submit', array_merge([
            'business_name' => 'Mobile Pro LLC',
            'service_area_zip' => '90210',
            'agreed' => '1',
            'id_front' => UploadedFile::fake()->image('id_front.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ], $overrides), ['Accept' => 'application/json']);
    }
}
