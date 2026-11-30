<?php

declare(strict_types=1);

namespace Tests\Feature\Community;

use App\Contracts\Ai\ContractorAssistantContract;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Without a contractor assistant bound, its three endpoints answer 503. */
final class ContractorAssistantUnavailableTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_assistant_endpoint_answers_503(): void
    {
        $this->app->offsetUnset(ContractorAssistantContract::class);
        $contractor = User::factory()->create([
            'is_contractor' => true,
            'active_profile' => 'contractor',
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        Company::create(['owner_id' => $contractor->id, 'name' => 'Co', 'is_active' => true]);

        $this->actingAs($contractor)->postJson('/portal/contractor/api/assistant/query', ['message' => 'How was my week?'])
            ->assertStatus(503)->assertExactJson(['error' => 'assistant_not_configured']);
        $this->actingAs($contractor)->getJson('/portal/contractor/api/assistant/suggestions')->assertStatus(503);
        $this->actingAs($contractor)->getJson('/portal/contractor/api/assistant/summary')->assertStatus(503);
    }
}
