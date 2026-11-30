<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Override;
use Tests\TestCase;

/**
 * The app saves its hours from a copy it read earlier, sometimes from the offline queue hours later. A job booked
 * in between must stay busy; the app's own blocks are the only busy entries it may change.
 */
final class TheAppsHoursSaveKeepsTheJobsBookedSinceTest extends TestCase
{
    use RefreshDatabase;

    private ProviderAvailability $row;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::query()->create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $this->row = ProviderAvailability::ensureGlobal($company->id);
        Sanctum::actingAs($pro);
    }

    public function test_a_job_booked_after_the_app_read_its_hours_stays_busy_and_the_apps_block_is_saved(): void
    {
        $this->getJson('/api/contractor/availability')->assertOk();
        $this->row->markAsBusy('2026-11-04T15:00:00+00:00', 60, 41);

        $block = ['start' => '2026-11-05T14:00:00+00:00', 'end' => '2026-11-05T16:00:00+00:00', 'reason' => 'blocked'];
        $this->putJson('/api/contractor/availability', $this->hours(['busy_slots' => [$block]]))->assertOk();

        $this->assertSame([41], $this->jobs(), 'the job booked since was erased');
        $this->assertContains('blocked', array_column($this->busy(), 'reason'), "the app's own block was not saved");
    }

    public function test_the_app_cannot_add_or_remove_a_jobs_busy_entry(): void
    {
        $this->row->markAsBusy('2026-11-04T15:00:00+00:00', 60, 41);
        $forged = ['start' => '2026-11-06T15:00:00+00:00', 'end' => '2026-11-06T16:00:00+00:00', 'reason' => 'appointment', 'appointment_id' => 99];

        $this->putJson('/api/contractor/availability', $this->hours(['busy_slots' => [$forged]]))->assertOk();
        $this->assertSame([41], $this->jobs());

        $this->putJson('/api/contractor/availability', $this->hours())->assertOk();
        $this->assertSame([41], $this->jobs(), 'a save without busy_slots wiped the jobs');
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return non-empty-array<string, mixed>
     */
    private function hours(array $extra = []): array
    {
        return ['slots' => [['start' => '08:00', 'end' => '17:00']], 'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], ...$extra];
    }

    /** @return list<array<array-key, mixed>> */
    private function busy(): array
    {
        $busy = $this->row->refresh()->busy_slots;
        $entries = [];
        foreach (is_array($busy) ? $busy : [] as $slot) {
            if (is_array($slot)) {
                $entries[] = $slot;
            }
        }

        return $entries;
    }

    /** @return list<int> the jobs among the busy entries, by appointment id */
    private function jobs(): array
    {
        $ids = [];
        foreach ($this->busy() as $slot) {
            if (is_int($slot['appointment_id'] ?? null)) {
                $ids[] = $slot['appointment_id'];
            }
        }

        return $ids;
    }
}
