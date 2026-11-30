<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ProfileTradesSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_trades_slugs_resolve_to_subtypes_and_sync(): void
    {
        $this->seedSpecialties();
        $user = $this->contractor();
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro',
            'last_name' => 'Trade',
            'email' => $user->email,
            'trades' => ['painting', 'plumbing'],
        ])->assertOk();

        $names = $user->company?->specialtySubtypes()->pluck('name')->all();
        $this->assertContains('Interior Painting', $names ?? []);
        $this->assertContains('Exterior Painting', $names);
        $this->assertContains('Leak Repair', $names);
    }

    public function test_trades_sync_replaces_previous_set(): void
    {
        $this->seedSpecialties();
        $user = $this->contractor();
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro', 'last_name' => 'Trade', 'email' => $user->email,
            'trades' => ['painting', 'plumbing'],
        ])->assertOk();

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro', 'last_name' => 'Trade', 'email' => $user->email,
            'trades' => ['plumbing'],
        ])->assertOk();

        $names = $user->company?->refresh()->specialtySubtypes()->pluck('name')->all();
        $this->assertSame(['Leak Repair'], $names);
    }

    public function test_omitting_trades_leaves_specialties_untouched(): void
    {
        $this->seedSpecialties();
        $user = $this->contractor();
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro', 'last_name' => 'Trade', 'email' => $user->email,
            'trades' => ['painting'],
        ])->assertOk();

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro', 'last_name' => 'Changed', 'email' => $user->email,
        ])->assertOk();

        $count = $user->company?->refresh()->specialtySubtypes()->count();
        $this->assertSame(2, $count);
    }

    public function test_empty_trades_array_does_not_wipe_specialties(): void
    {
        $this->seedSpecialties();
        $user = $this->contractor();
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro', 'last_name' => 'Trade', 'email' => $user->email,
            'trades' => ['painting'],
        ])->assertOk();

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro', 'last_name' => 'Trade', 'email' => $user->email,
            'trades' => [],
        ])->assertOk();

        $this->assertSame(2, $user->company?->refresh()->specialtySubtypes()->count());
    }

    public function test_carpentry_slug_maps_to_carpenter_specialty(): void
    {
        $this->seedSpecialties();
        $user = $this->contractor();
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', [
            'first_name' => 'Pro', 'last_name' => 'Trade', 'email' => $user->email,
            'trades' => ['carpentry'],
        ])->assertOk();

        $names = $user->company?->specialtySubtypes()->pluck('name')->all();
        $this->assertSame(['Framing'], $names);
    }

    private function seedSpecialties(): void
    {
        $painting = Specialty::create(['name' => 'Painting', 'slug' => 'painting']);
        $plumbing = Specialty::create(['name' => 'Plumbing', 'slug' => 'plumbing']);
        $carpenter = Specialty::create(['name' => 'Carpenter', 'slug' => 'carpenter']);
        SpecialtySubtype::create(['specialty_id' => $painting->id, 'name' => 'Interior Painting']);
        SpecialtySubtype::create(['specialty_id' => $painting->id, 'name' => 'Exterior Painting']);
        SpecialtySubtype::create(['specialty_id' => $plumbing->id, 'name' => 'Leak Repair']);
        SpecialtySubtype::create(['specialty_id' => $carpenter->id, 'name' => 'Framing']);
    }

    private function contractor(): User
    {
        $user = User::create([
            'first_name' => 'Pro',
            'last_name' => 'Trade',
            'email' => 'pro'.uniqid().'@example.test',
            'password' => bcrypt('x'),
            'is_active' => true,
            'is_contractor' => true,
        ]);
        Company::create(['owner_id' => $user->id, 'name' => 'Pro Co', 'is_active' => true]);

        return $user;
    }
}
