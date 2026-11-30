<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\User;
use App\Services\ProfileCompletenessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ProfileZipcodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_zipcode_is_persisted_to_a_new_default_address(): void
    {
        $user = User::factory()->create();

        $response = $this->post_basics($user);

        $response->assertOk()
            ->assertJsonPath('user.zipcode', '78701');

        $this->assertDatabaseHas('addresses', [
            'addressable_type' => $user->getMorphClass(),
            'addressable_id' => $user->id,
            'zipcode' => '78701',
            'is_default' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'phone' => '+15125550100',
        ]);
    }

    public function test_existing_default_address_is_updated_without_duplicates(): void
    {
        $user = User::factory()->create();
        $user->addresses()->create(['zipcode' => '00000', 'is_default' => true]);

        $this->post_basics($user)->assertOk();

        $this->assertSame(1, $user->addresses()->count());
        $this->assertSame('78701', $user->addresses()->firstOrFail()->zipcode);
    }

    public function test_contractor_company_zipcode_stays_in_sync(): void
    {
        $user = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $user->id, 'name' => 'Test Co', 'zipcode' => '00000']);

        $this->post_basics($user)->assertOk();

        $this->assertSame('78701', $company->refresh()->zipcode);
    }

    public function test_completeness_gate_reports_zipcode_filled_after_update(): void
    {
        $user = User::factory()->create(['is_contractor' => false]);

        $this->post_basics($user)->assertOk();

        $result = resolve(ProfileCompletenessService::class)->projectFor($this->reloaded($user));

        $this->assertContains('zipcode', array_column($result['filled'], 'key'));
        $this->assertNotContains('zipcode', array_column($result['missing'], 'key'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return TestResponse<Response>
     */
    private function post_basics(User $user, array $overrides = []): TestResponse
    {
        Sanctum::actingAs($user);

        return $this->postJson('/api/profile/basics', array_merge([
            'zipcode' => '78701',
            'phone' => '+15125550100',
        ], $overrides));
    }
}
