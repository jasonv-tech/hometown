<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;

class AdminCompanySeeder extends Seeder
{
    public function run(): void
    {
        $adminCompany = Company::where('is_admin', true)->first();
        if ($adminCompany !== null) {
            $this->command->info('✅ La compañía admin ya existe.');

            return;
        }

        $adminUser = User::where('email', 'admin@wfskills.com')->first();
        $adminUser ??= User::create([
            'first_name' => 'System',
            'last_name' => 'Admin',
            'email' => 'admin@wfskills.com',
            'password' => bcrypt('Admin123!'),
            'is_contractor' => false,
            'is_active' => true,
        ]);

        $adminCompany = Company::create([
            'owner_id' => $adminUser->id,
            'name' => 'WF Admin Company',
            'logo_url' => null,
            'service_area' => 'Global',
            'zipcode' => null,
            'service_radius_km' => 9999,
            'hourly_rate' => 0,
            'is_active' => true,
            'is_admin' => true,
        ]);

        $this->openAllWeek($adminCompany);

        $this->command->info('🌟 Compañía admin y disponibilidad global creadas correctamente.');
    }

    /** The admin company's global weekday availability. */
    private function openAllWeek(Company $adminCompany): void
    {
        ProviderAvailability::updateOrCreate(
            [
                'company_id' => $adminCompany->id,
                'listing_id' => null,
                'date' => null,
                'is_generated' => true,
            ],
            [
                'is_active' => true,
                'slots' => $this->generateSlots(),
                'busy_slots' => [],
                'work_days' => [1, 2, 3, 4, 5],
                'vacation_days' => [],
            ]
        );
    }

    /**
     * Genera slots horarios de 9:00 a 18:00 cada hora.
     */
    /** @return list<array<string, mixed>> */
    private function generateSlots(): array
    {
        $slots = [];
        $start = Date::createFromTime(9, 0);
        $end = Date::createFromTime(18, 0);

        while ($start->lt($end)) {
            $slotStart = $start->copy();
            $slotEnd = $start->copy()->addHour();
            $slots[] = [
                'start' => $slotStart->toIso8601String(),
                'end' => $slotEnd->toIso8601String(),
            ];
            $start->addHour();
        }

        return $slots;
    }
}
