<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * The panel's calendar moves a week at a time and sent only where to start: the
 * end stayed at the end of this month, so the week after it came back empty. Its
 * days were UTC's, so an evening job sat on the next day.
 */
final class ThePanelCalendarShowsAWeekTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_week_past_the_end_of_the_month_shows_its_jobs_on_their_own_days(): void
    {
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        // 8 PM on October 6 in Mississippi: already October 7 in UTC.
        $job = Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create(['first_name' => 'Jane', 'last_name' => 'Porter'])->id,
            'status' => 'scheduled', 'service_title' => 'Gate repair', 'scheduled_at' => Date::parse('2026-10-06 20:00', Timezone::BUSINESS)->utc(),
        ]);

        $page = data_get($this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/dashboard/v2/calendar?start=2026-10-05')->viewData('page'), 'props');

        $this->assertSame(['start' => '2026-10-05', 'end' => '2026-10-11'], data_get($page, 'range'));
        $this->assertSame([[$job->id, 'Jane Porter']], array_map(fn (mixed $e): array => [data_get($e, 'id'), data_get($e, 'customer')], $this->arr(data_get($page, 'events'))));
    }
}
