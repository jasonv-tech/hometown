<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\FeedbackReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class FeedbackReportTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_consumer_can_submit_feedback(): void
    {
        Sanctum::actingAs($this->user());

        $this->postJson('/api/app/feedback', [
            'type' => 'bug',
            'message' => 'The agenda screen is blank',
            'app_version' => '1.4.1',
            'platform' => 'android',
        ])->assertCreated();

        $this->assertDatabaseHas('feedback_reports', [
            'type' => 'bug',
            'role' => 'consumer',
            'status' => 'open',
            'message' => 'The agenda screen is blank',
        ]);
    }

    public function test_contractor_role_is_recorded(): void
    {
        Sanctum::actingAs($this->user(contractor: true));

        $this->postJson('/api/app/feedback', [
            'type' => 'suggestion',
            'message' => 'Add lead-time settings',
        ])->assertCreated();

        $this->assertDatabaseHas('feedback_reports', ['role' => 'contractor', 'type' => 'suggestion']);
    }

    public function test_screenshot_is_stored_on_the_private_disk(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->user());

        $this->postJson('/api/app/feedback', [
            'type' => 'bug',
            'message' => 'See attached',
            'screenshot' => UploadedFile::fake()->image('bug.png'),
        ])->assertCreated();

        $report = FeedbackReport::first();
        $this->assertNotNull($report?->screenshot_path);
        Storage::disk('local')->assertExists($report->screenshot_path);
    }

    public function test_message_is_required(): void
    {
        Sanctum::actingAs($this->user());

        $this->postJson('/api/app/feedback', ['type' => 'bug'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');
    }

    public function test_admin_can_list_and_update_status(): void
    {
        $report = FeedbackReport::create([
            'role' => 'consumer',
            'type' => 'bug',
            'message' => 'Something broke',
            'status' => 'open',
        ]);

        $admin = $this->user();
        $admin->update(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard/v2/feedback')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('feedback/index')->where('counts.open', 1));

        $this->actingAs($admin)->patch("/dashboard/v2/feedback/{$report->id}", ['status' => 'resolved', 'admin_notes' => 'Fixed in next build'])
            ->assertRedirect();

        $this->assertSame('resolved', $report->refresh()->status);
    }

    private function user(bool $contractor = false): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'F',
            'last_name' => (string) $this->seq,
            'email' => 'f'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_contractor' => $contractor,
            'is_active' => true,
        ]);
    }
}
