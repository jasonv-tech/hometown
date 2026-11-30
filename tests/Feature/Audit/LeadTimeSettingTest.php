<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LeadTimeSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_contractor_can_set_min_lead_minutes(): void
    {
        $user = $this->contractor();
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', ['min_lead_minutes' => 240])->assertOk();

        $this->assertSame(240, $user->company()->firstOrFail()->min_lead_minutes);
    }

    public function test_min_lead_minutes_is_bounded_to_4h_and_4d(): void
    {
        Sanctum::actingAs($this->contractor());

        $this->putJson('/api/user/profile', ['min_lead_minutes' => 239])
            ->assertJsonValidationErrors('min_lead_minutes');
        $this->putJson('/api/user/profile', ['min_lead_minutes' => 5761])
            ->assertJsonValidationErrors('min_lead_minutes');
    }

    public function test_null_resets_to_default(): void
    {
        $user = $this->contractor();
        $user->company()->firstOrFail()->update(['min_lead_minutes' => 480]);
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', ['min_lead_minutes' => null])->assertOk();

        $this->assertNull($user->company()->firstOrFail()->refresh()->min_lead_minutes);
    }

    private function contractor(): User
    {
        $user = User::factory()->create(['is_contractor' => true]);
        Company::create(['owner_id' => $user->id, 'name' => 'Co', 'is_active' => true]);

        return $user;
    }
}
