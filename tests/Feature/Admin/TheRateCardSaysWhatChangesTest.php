<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\TaskRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * A researched rate waiting for approval showed "$720 → $420 −50%": the percentage
 * came from the hours per foot alone, without the fixed hours and the minimum that
 * the two prices beside it include.
 */
final class TheRateCardSaysWhatChangesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_change_is_the_change_in_the_prices_shown(): void
    {
        $row = fn (string $slug, float $perFoot, string $status): TaskRate => TaskRate::create([
            'slug' => $slug, 'trade' => 'fence', 'action' => 'stain', 'unit' => 'linear_foot',
            'setup_hours' => 2, 'hours_per_unit' => $perFoot, 'min_hours' => 4,
            'crew_size' => 1, 'hourly_band_min' => 50, 'typical_hourly' => 60, 'hourly_band_max' => 90,
            'status' => $status, 'confidence' => 0.8,
        ]);
        $row('test.fence.stain', 0.1, 'approved');
        $row('test.fence.stain.candidate', 0.05, 'candidate');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/dashboard/v2/rates')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('candidates.0.now.price', 720)
                ->where('candidates.0.proposed.price', 420)
                // 12 hours to 7 for 100 ft: -42%, not the -50% of the per-foot figure.
                ->where('candidates.0.change_pct', -42));
    }
}
