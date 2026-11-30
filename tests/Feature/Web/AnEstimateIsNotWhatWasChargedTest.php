<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Typed;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/**
 * Homie books at the low end of its estimate, so a job has a figure while it is ahead. A job closed without what the
 * pro charged kept it, and the money pages counted it. Jobs closed that way before 28-sep lose it too, and the app's
 * way of closing a job takes what the pro charged when it sends it.
 */
final class AnEstimateIsNotWhatWasChargedTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->pro = User::factory()->create(['is_contractor' => true]);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
    }

    public function test_the_jobs_closed_at_the_low_end_of_an_estimate_before_lose_that_figure(): void
    {
        $estimate = $this->job(['status' => 'completed', 'price' => 317, 'price_min' => 317, 'price_max' => 475]);
        $given = $this->job(['status' => 'completed', 'price' => 400, 'price_min' => 317, 'price_max' => 475]);
        $given->setMeta(Appointment::META_PRICE_IS_FINAL, '1');

        $fixed = $this->job(['status' => 'completed', 'price' => 160, 'price_min' => 160, 'price_max' => 160]);
        $ahead = $this->job(['status' => 'scheduled', 'price' => 317, 'price_min' => 317, 'price_max' => 475, 'scheduled_at' => now()->addDay()]);
        // A price someone set after the booking, not Homie's low end, is not the migration's to clear.
        $changed = $this->job(['status' => 'completed', 'price' => 425, 'price_min' => 317, 'price_max' => 475]);
        // Nor is the low end a pro said is what they charged.
        $confirmed = $this->job(['status' => 'completed', 'price' => 317, 'price_min' => 317, 'price_max' => 475]);
        $confirmed->setMeta(Appointment::META_PRICE_IS_FINAL, '1');

        $this->migrate('2026_09_28_000002_an_estimate_is_not_what_was_charged.php');
        $this->migrate('2026_09_28_000002_an_estimate_is_not_what_was_charged.php');

        $this->assertNull($estimate->refresh()->price);
        $this->assertSame(
            [400.0, 160.0, 317.0, 425.0, 317.0],
            [(float) $given->refresh()->price, (float) $fixed->refresh()->price, (float) $ahead->refresh()->price, (float) $changed->refresh()->price, (float) $confirmed->refresh()->price],
        );
    }

    public function test_closing_a_job_through_the_api_takes_what_the_pro_charged(): void
    {
        $range = $this->job(['status' => 'in_progress', 'price' => 317, 'price_min' => 317, 'price_max' => 475]);
        $silent = $this->job(['status' => 'in_progress', 'price' => 317, 'price_min' => 317, 'price_max' => 475]);

        // MariaDB gives the decimal as "450.00", SQLite as 450.
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$range->id}/complete", ['price' => 450])
            ->assertOk()->assertJsonPath('appointment.price', fn (mixed $price): bool => Typed::float($price) === 450.0)->assertJsonPath('appointment.price_min', null);
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$silent->id}/complete")->assertOk();
        $this->assertNull($silent->refresh()->price);
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$range->id}/complete", ['price' => -5])->assertStatus(422);
        // Through the status endpoint too, with what was charged or without it: it answered 500.
        $viaStatus = $this->job(['status' => 'in_progress', 'price' => 317, 'price_min' => 317, 'price_max' => 475]);
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$viaStatus->id}/status", ['status' => 'completed', 'price' => 400])
            ->assertOk()->assertJsonPath('appointment.price', fn (mixed $price): bool => Typed::float($price) === 400.0);
        $unpriced = $this->job(['status' => 'in_progress', 'price' => 317, 'price_min' => 317, 'price_max' => 475]);
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$unpriced->id}/status", ['status' => 'completed'])->assertOk();
        $this->assertSame('completed', $unpriced->refresh()->status);
        $this->assertNull($unpriced->refresh()->price);
        // Whose job it is comes first: a stranger hears no, not what is wrong with the price.
        $open = $this->job(['status' => 'in_progress', 'price' => 317, 'price_min' => 317, 'price_max' => 475]);
        $this->actingAs(User::factory()->create(), 'sanctum')->postJson("/api/appointments/{$open->id}/complete", ['price' => -5])->assertForbidden();
    }

    /**
     * @param  array<string, string>|array<string, int>|array<string, CarbonInterface>  $fields
     */
    private function job(array $fields): Appointment
    {
        return tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'created_by_ai' => true,
            'service_title' => 'Deck staining', 'scheduled_at' => now()->subDay(), ...Typed::keyed($fields),
        ])->save());
    }
}
