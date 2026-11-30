<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Override;
use Tests\TestCase;

/**
 * A pro can set a price and reschedule a lead with no time on it: such a lead is `pending`, and this endpoint's status
 * rule accepts that state too. More in docs/internal/audit/AppJobPendingSyncTest.md.
 */
final class AppJobPendingSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->contractor = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('o').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'is_contractor' => true,
        ]);
        Sanctum::actingAs($this->contractor);
    }

    public function test_a_priced_lead_with_no_time_reaches_the_cloud(): void
    {
        $response = $this->postJson('/api/jobs', [
            'client_id' => '22222222-2222-4222-8222-222222222222',
            'status' => 'pending',
            'service_title' => 'rotten fascia replaced',
            'price_min' => 150,
            'price_max' => 180,
            'updated_at_ms' => 1784261950000,
        ]);

        $response->assertSuccessful();

        $job = AppJob::where('client_id', '22222222-2222-4222-8222-222222222222')->first();
        $this->assertNotNull($job, 'The lead never left the phone.');
        $this->assertSame('pending', $job->status);
        $this->assertNull($job->scheduled_at, 'A lead has no time yet — that is the point.');
    }

    public function test_pricing_a_lead_that_already_synced_sticks(): void
    {
        $job = AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => '33333333-3333-4333-8333-333333333333',
            'status' => 'pending',
            'service_title' => 'rotten fascia replaced',
            'updated_at_ms' => 1,
        ]);

        $this->patchJson('/api/jobs/33333333-3333-4333-8333-333333333333', [
            'status' => 'pending',
            'service_title' => 'rotten fascia replaced',
            'price_min' => 150,
            'price_max' => 180,
            'updated_at_ms' => 1784261950000,
        ])->assertSuccessful();

        $job->refresh();
        $this->assertEquals(150, $job->price_min);
        $this->assertEquals(180, $job->price_max);
    }

    /**
     * The moment a time is agreed the same row becomes a real booking, so both
     * states have to travel over the same endpoint.
     */
    public function test_scheduling_that_lead_still_works(): void
    {
        AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => '44444444-4444-4444-8444-444444444444',
            'status' => 'pending',
            'service_title' => 'rotten fascia replaced',
            'updated_at_ms' => 1,
        ]);

        $this->patchJson('/api/jobs/44444444-4444-4444-8444-444444444444', [
            'status' => 'scheduled',
            'service_title' => 'rotten fascia replaced',
            'scheduled_at' => '2026-07-17T14:00:00.000Z',
            'updated_at_ms' => 1784261960000,
        ])->assertSuccessful();

        $job = AppJob::where('client_id', '44444444-4444-4444-8444-444444444444')->firstOrFail();
        $this->assertSame('scheduled', $job->status);
        $this->assertSame('2026-07-17 14:00:00', $job->scheduled_at?->utc()->format('Y-m-d H:i:s'));
    }

    public function test_a_status_the_app_cannot_produce_is_still_refused(): void
    {
        $this->postJson('/api/jobs', [
            'client_id' => '55555555-5555-4555-8555-555555555555',
            'status' => 'whatever',
            'service_title' => 'x',
            'updated_at_ms' => 1,
        ])->assertStatus(422);
    }
}
