<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Contractors\ProvisionContractorAction;
use App\Mail\AdminNewContractorMail;
use App\Mail\ContractorPendingReviewMail;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserQuest;
use App\Services\Social\ProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class SocialAuthContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_apple_login_accepts_legacy_id_token_alias(): void
    {
        $response = $this->postJson('/api/auth/apple', ['id_token' => 'not-a-real-token']);

        $this->assertNotSame(422, $response->status());
    }

    public function test_apple_login_accepts_legacy_flat_name_fields(): void
    {
        $response = $this->postJson('/api/auth/apple', [
            'id_token' => 'not-a-real-token',
            'first_name' => 'Ana',
            'last_name' => 'García',
        ]);

        $this->assertNotSame(422, $response->status());
    }

    public function test_apple_login_still_requires_a_token(): void
    {
        $this->postJson('/api/auth/apple', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['identity_token']);
    }

    public function test_social_login_accepts_role_fields(): void
    {
        $google = $this->postJson('/api/auth/google', [
            'id_token' => 'not-a-real-token',
            'is_contractor' => true,
            'business_name' => 'Ana Plumbing',
        ]);
        $this->assertNotSame(422, $google->status());

        $apple = $this->postJson('/api/auth/apple', [
            'identity_token' => 'not-a-real-token',
            'is_contractor' => true,
        ]);
        $this->assertNotSame(422, $apple->status());
    }

    public function test_social_login_rejects_malformed_role_fields(): void
    {
        $this->postJson('/api/auth/google', [
            'id_token' => 'not-a-real-token',
            'is_contractor' => 'maybe',
        ])->assertStatus(422)->assertJsonValidationErrors(['is_contractor']);

        $this->postJson('/api/auth/apple', [
            'identity_token' => 'not-a-real-token',
            'business_name' => 'x',
        ])->assertStatus(422)->assertJsonValidationErrors(['business_name']);
    }

    public function test_provisioning_creates_full_contractor_setup(): void
    {
        Mail::fake();
        QuestDefinition::create(['code' => 'first-job', 'title' => 'First job', 'xp_value' => 10, 'category' => 'onboarding']);
        QuestDefinition::create(['code' => 'level-up', 'title' => 'Level up', 'xp_value' => 20, 'category' => 'growth']);
        $user = User::factory()->create(['is_contractor' => false]);

        $company = resolve(ProvisionContractorAction::class)->execute($user, 'Ana Plumbing');

        $user->refresh();
        $this->assertTrue((bool) $user->is_contractor);
        $this->assertTrue((bool) $user->is_dual_profile);
        $this->assertSame(User::CONTRACTOR_STATUS_PENDING, $user->contractor_status);
        $this->assertSame('Ana Plumbing', $company->name);
        $this->assertFalse((bool) $company->is_active);
        $this->assertDatabaseHas('onboarding_progress', ['user_id' => $user->id, 'profile_type' => 'contractor']);
        $this->assertDatabaseHas('user_ranks', ['user_id' => $user->id, 'rank' => 'INITIATE']);
        $this->assertDatabaseHas('user_quests', ['user_id' => $user->id, 'status' => 'in_progress']);
        $this->assertDatabaseHas('user_quests', ['user_id' => $user->id, 'status' => 'locked']);
        Mail::assertQueued(ContractorPendingReviewMail::class);
        Mail::assertQueued(AdminNewContractorMail::class);
    }

    public function test_provisioning_is_idempotent_and_falls_back_to_full_name(): void
    {
        Mail::fake();
        QuestDefinition::create(['code' => 'first-job', 'title' => 'First job', 'xp_value' => 10, 'category' => 'onboarding']);
        $user = User::factory()->create([
            'is_contractor' => false,
            'first_name' => 'Ana',
            'last_name' => 'García',
        ]);

        $first = resolve(ProvisionContractorAction::class)->execute($user);
        $second = resolve(ProvisionContractorAction::class)->execute($user->refresh(), 'Other Name');

        $this->assertSame('Ana García', $first->name);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $user->companies()->count());
        $this->assertSame(1, UserQuest::where('user_id', $user->id)->count());
    }

    public function test_public_snapshot_exposes_verification_status(): void
    {
        $verified = User::factory()->create([
            'is_contractor' => true,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $consumer = User::factory()->create(['is_contractor' => false]);

        $service = resolve(ProfileService::class);

        $this->assertSame('verified', data_get($service->publicSnapshot($verified), 'verification_status'));
        $this->assertNull(data_get($service->publicSnapshot($consumer), 'verification_status'));
    }
}
