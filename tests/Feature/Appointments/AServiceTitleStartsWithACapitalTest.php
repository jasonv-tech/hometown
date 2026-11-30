<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Homie saved the customer's words as the job's title, so the same list read
 * "junk removal" next to "Drywall Repair".
 */
final class AServiceTitleStartsWithACapitalTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_title_starts_with_a_capital_and_keeps_the_rest(): void
    {
        $job = $this->job(' junk removal after the storm ');

        $this->assertSame('Junk removal after the storm', $job->refresh()->service_title);
        $job->update(['service_title' => 'Trex deck wash']);
        $this->assertSame('Trex deck wash', $job->refresh()->service_title);
    }

    public function test_the_titles_already_saved_are_brought_in_line(): void
    {
        $job = $this->job('Gate repair');
        DB::table('appointments')->where('id', $job->id)->update(['service_title' => 'fence installation']);

        $this->migrate('2026_09_26_000002_service_titles_start_with_a_capital.php');

        $this->assertSame('Fence installation', $job->refresh()->service_title);
    }

    private function job(string $title): Appointment
    {
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);

        return Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDay(), 'service_title' => $title,
        ]);
    }
}
