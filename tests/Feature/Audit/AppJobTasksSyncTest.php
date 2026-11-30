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
 * A job's punch list has to survive the same offline round-trip as the rest of the row: push it, pull it back
 * byte-for-byte, mark a task done, and never let a stale write wipe it. The list lives inline as JSON, so the whole-row
 * last-write-wins guard is the only thing protecting it.
 */
final class AppJobTasksSyncTest extends TestCase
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

    public function test_a_punch_list_round_trips_intact(): void
    {
        $this->postJson('/api/jobs', [
            'client_id' => '11111111-1111-4111-8111-111111111111',
            'status' => 'scheduled',
            'service_title' => 'Turnover clean',
            'tasks' => $this->samplePunchList(),
            'updated_at_ms' => 1784261950000,
        ])->assertSuccessful();

        $pulled = $this->getJson('/api/jobs?since=0')
            ->assertSuccessful()
            ->json('data.0.tasks');

        $this->assertSame($this->samplePunchList(), $pulled);
    }

    public function test_a_job_with_no_punch_list_pulls_an_empty_array(): void
    {
        AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => '22222222-2222-4222-8222-222222222222',
            'status' => 'pending',
            'service_title' => 'No list yet',
            'updated_at_ms' => 5,
        ]);

        $tasks = $this->getJson('/api/jobs?since=0')->json('data.0.tasks');
        $this->assertSame([], $tasks, 'The app maps over tasks unconditionally.');
    }

    public function test_a_task_without_a_title_is_refused(): void
    {
        $this->postJson('/api/jobs', [
            'client_id' => '33333333-3333-4333-8333-333333333333',
            'status' => 'scheduled',
            'service_title' => 'Turnover clean',
            'tasks' => [
                ['id' => 'a1', 'title' => '', 'done' => false],
            ],
            'updated_at_ms' => 1784261950000,
        ])->assertStatus(422);
    }

    public function test_marking_a_task_done_persists(): void
    {
        AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => '44444444-4444-4444-8444-444444444444',
            'status' => 'scheduled',
            'service_title' => 'Turnover clean',
            'tasks' => $this->samplePunchList(),
            'updated_at_ms' => 1,
        ]);

        $done = $this->samplePunchList();
        $done[0]['done'] = true;

        $this->patchJson('/api/jobs/44444444-4444-4444-8444-444444444444', [
            'status' => 'scheduled',
            'service_title' => 'Turnover clean',
            'tasks' => $done,
            'updated_at_ms' => 1784261960000,
        ])->assertSuccessful();

        $job = AppJob::where('client_id', '44444444-4444-4444-8444-444444444444')->firstOrFail();
        $this->assertTrue(data_get($job->tasks, '0.done'));
    }

    public function test_a_stale_write_does_not_clobber_the_punch_list(): void
    {
        AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => '55555555-5555-4555-8555-555555555555',
            'status' => 'scheduled',
            'service_title' => 'Turnover clean',
            'tasks' => $this->samplePunchList(),
            'updated_at_ms' => 1784261960000,
        ]);

        // An older edit arrives late with a wiped list, it must lose.
        $this->patchJson('/api/jobs/55555555-5555-4555-8555-555555555555', [
            'status' => 'scheduled',
            'service_title' => 'Turnover clean',
            'tasks' => [],
            'updated_at_ms' => 1,
        ])->assertStatus(409);

        $job = AppJob::where('client_id', '55555555-5555-4555-8555-555555555555')->firstOrFail();
        $this->assertCount(2, $job->tasks ?? [], 'The stale write wiped the list.');
    }

    /** @return array{array{id: string, title: string, done: bool, section: string, photo: null}, array{id: string, title: string, done: bool, section: string, photo: string}} array<string, */
    private function samplePunchList(): array
    {
        return [
            ['id' => 'a1', 'title' => 'Patch drywall', 'done' => false, 'section' => 'Kitchen', 'photo' => null],
            ['id' => 'b2', 'title' => 'Caulk tub', 'done' => true, 'section' => 'Bathroom', 'photo' => 'https://cdn.test/x.jpg'],
        ];
    }
}
