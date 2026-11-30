<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Super Admin', 'slug' => 'super_admin', 'description' => 'Full access to all features'],
            ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Manage users, contractors, and listings'],
            ['name' => 'Support', 'slug' => 'support', 'description' => 'Handle customer support tickets'],
            ['name' => 'Listings Manager', 'slug' => 'listings_manager', 'description' => 'Manage listings and contractors'],
            ['name' => 'Appointments Manager', 'slug' => 'appointments_manager', 'description' => 'Manage appointments and users'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }

        echo "Roles seeded successfully!\n";
    }
}
