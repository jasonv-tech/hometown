<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Contracts\Services\ProviderSearchServiceContract;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

/** Jason, 30-oct: pros outside a job's area who would still travel for it, found by name and kept at hand. */
final class AFavoriteProIsReferredFromAnywhereTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pro_found_by_name_and_starred_comes_first_in_the_referrals(): void
    {
        $jason = User::factory()->create(['first_name' => 'Jason', 'is_contractor' => true]);
        $mine = Company::create(['owner_id' => $jason->id, 'name' => 'Hometown Workforce', 'is_active' => true, 'is_admin' => false]);
        $farAway = Company::create(['owner_id' => User::factory()->create(['is_contractor' => true])->id, 'name' => 'Gulf Coast Electric', 'is_active' => true, 'is_admin' => false]);
        $nearby = Company::create(['owner_id' => User::factory()->create(['is_contractor' => true])->id, 'name' => 'Biloxi Lights', 'is_active' => true, 'is_admin' => false]);
        $job = Appointment::create(['company_id' => $mine->id, 'user_id' => $jason->id, 'status' => 'scheduled', 'scheduled_at' => now()->addDays(3), 'service_title' => 'Two Exterior Floodlights']);
        $search = Mockery::mock(ProviderSearchServiceContract::class);
        $search->shouldReceive('search')->andReturn(['options' => [['company_id' => $nearby->id, 'company_name' => 'Biloxi Lights', 'rating' => 4.8]]]);
        $this->app->instance(ProviderSearchServiceContract::class, $search);
        Sanctum::actingAs($jason);

        $found = $this->getJson('/api/app/pros/search?q=gulf')->assertOk()->json('pros');
        $this->assertSame([['company_id' => $farAway->id, 'owner_user_id' => $farAway->owner_id, 'company_name' => 'Gulf Coast Electric', 'favorite' => false]], $found);
        $this->assertSame([], $this->getJson('/api/app/pros/search?q=hometown')->json('pros'));

        $this->postJson('/api/app/pro-favorites', ['company_id' => $farAway->id])->assertOk();
        $this->assertTrue($this->getJson('/api/app/pros/search?q=gulf')->json('pros.0.favorite'));

        $pros = $this->getJson("/api/app/job-referrals/{$job->id}/nearby-pros")->assertOk()->json('pros');
        $this->assertSame([$farAway->id, $nearby->id], array_column($pros, 'company_id'));
        $this->assertSame([true, false], array_column($pros, 'favorite'));

        $this->deleteJson("/api/app/pro-favorites/{$farAway->id}")->assertOk();
        $this->assertSame([$nearby->id], array_column($this->getJson("/api/app/job-referrals/{$job->id}/nearby-pros")->json('pros'), 'company_id'));
    }

    public function test_the_pros_own_company_cannot_be_starred(): void
    {
        $jason = User::factory()->create(['is_contractor' => true]);
        $mine = Company::create(['owner_id' => $jason->id, 'name' => 'Hometown Workforce', 'is_active' => true, 'is_admin' => false]);
        Sanctum::actingAs($jason);

        $this->postJson('/api/app/pro-favorites', ['company_id' => $mine->id])->assertNotFound();
    }
}
