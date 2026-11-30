<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds a baseline admin account wired for the v2 panel. Safe to re-run, upserts on email. Use in local dev and
 * Playwright CI. Envs: ADMIN_V2_SEED_EMAIL (default admin-v2@hometown.local) ADMIN_V2_SEED_PASSWORD (default
 * AdminV2!123)
 */
class AdminV2Seeder extends Seeder
{
    public function run(): void
    {
        $email = Typed::string(config('seed.admin_v2.email'), 'admin-v2@hometown.local');
        $password = Typed::string(config('seed.admin_v2.password'), 'AdminV2!123');

        User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => 'Admin',
                'last_name' => 'V2',
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'admin_v2_opt_in' => true,
                'is_active' => true,
                'is_contractor' => false,
            ],
        );

        $this->command?->info("Admin V2 seed ready: {$email}");
    }
}
