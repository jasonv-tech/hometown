<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Super Admin
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@hometown.com'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => Hash::make('Sup3rAdmin!$l_1'),
                'phone' => '+1-555-0001',
                'role' => 'user',
                'is_contractor' => false,
                'is_active' => true,
                'joined_at' => now()->subMonths(12),
                'language' => 'en',
                'timezone' => 'America/Mexico_City',
            ]
        );

        // Assign role
        $superAdminRole = Role::where('slug', 'super_admin')->first();
        if ($superAdminRole !== null) {
            $superAdmin->roles()->sync([$superAdminRole->id]);
        }

        $this->command->info('Admin users seeded successfully!');
    }
}
