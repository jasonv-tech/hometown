<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * A role is held through the user's own column or through user_roles, the two
 * ways the permission check reads it. The page counted only the column.
 */
final class TheRolesPageCountsEachPersonOnceTest extends TestCase
{
    use RefreshDatabase;

    public function test_people_are_counted_through_either_way_and_once(): void
    {
        $support = Role::create(['name' => 'Support', 'slug' => 'support', 'description' => 'Answers tickets.']);
        User::factory()->create(['role' => 'support']);
        User::factory()->create()->roles()->attach($support);
        $both = User::factory()->create(['role' => 'support']);
        $both->roles()->attach($support);
        User::factory()->create(['role' => 'user']);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get('/dashboard/v2/roles')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('roles.0.slug', 'support')
                ->where('roles.0.people', 3));
    }
}
