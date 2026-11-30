<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\Skill;
use App\Models\SpecialtySubtype;
use App\Models\User;
use App\Models\UserSkill;
use Hometown\Intelligence\Database\Seeders\TaskRateSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * One contractor, fully set up, for local walkthroughs. Getting a contractor to the point where the assistant will
 * quote for them takes six admin screens and an email code, and the first time it was done by hand. Then a
 * `migrate:fresh` for one new column threw all of it away. More in docs/internal/audit/LocalTestBenchSeeder.md.
 *
 * @see docs — the environment notes in the project memory
 */
class LocalTestBenchSeeder extends Seeder
{
    public const string PASSWORD = 'HometownWF2026!';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('LocalTestBenchSeeder is for local use only.');

            return;
        }

        $this->call([
            SimplifiedSpecialtySeeder::class,
            QuestDefinitionSeeder::class,
            PermissionsSeeder::class,
            TaskRateSeeder::class,
        ]);

        $staff = $this->staff();
        $dana = $this->contractor();
        $this->client();

        $this->command?->info("Bench ready. Admin {$staff->email}, contractor {$dana->email}, password ".self::PASSWORD);
    }

    private function staff(): User
    {
        return User::updateOrCreate(
            ['email' => 'sam.ops@example.test'],
            [
                'first_name' => 'Sam', 'last_name' => 'Ops',
                'password' => Hash::make(self::PASSWORD),
                'phone' => '+1 (228) 555-0100',
                'is_active' => true, 'email_verified_at' => now(),
                'role' => 'super_admin',
            ],
        );
    }

    /**
     * Dana: verified, approved, with hours and her own rates. The rates matter most, user_skills.hourly_rate is what
     * makes a quote this pro's price rather than the trade's average, and it is the column nothing in this codebase
     * read until the pricing engine.
     */
    private function contractor(): User
    {
        $dana = User::updateOrCreate(
            ['email' => 'dana.whitfield@example.test'],
            [
                'first_name' => 'Dana', 'last_name' => 'Whitfield',
                'password' => Hash::make(self::PASSWORD),
                'phone' => '+1 (228) 555-0142',
                'timezone' => 'America/Chicago',
                'is_contractor' => true, 'is_active' => true, 'is_dual_profile' => true,
                'active_profile' => 'contractor',
                'email_verified_at' => now(),
                'contractor_status' => 'approved',
                'contractor_account_status' => 'active',
                'contractor_verification_status' => 'verified',
                'joined_at' => now(),
            ],
        );

        $company = Company::updateOrCreate(
            ['owner_id' => $dana->id],
            [
                'name' => 'Whitfield Fence & Deck',
                'service_area' => 'Biloxi, MS 39531',
                'zipcode' => '39531',
                'latitude' => 30.4103, 'longitude' => -88.9245,
                'service_radius_km' => 40,
                // Active is what ProviderSearchService gates on; without it the
                // assistant finds nobody and never reaches a price.
                'is_active' => true, 'is_admin' => false,
            ],
        );

        $this->giveTheTrades($company, $dana);

        // Monday to Friday, nine to five. is_generated and the null date are
        // both load-bearing: the provider search filters on them, and a company
        // without this row is invisible however complete it looks.
        ProviderAvailability::updateOrCreate(
            ['company_id' => $company->id, 'date' => null],
            [
                'slots' => collect(range(1, 5))
                    ->map(fn (int $d): array => ['day' => $d, 'start' => '09:00', 'end' => '17:00'])
                    ->all(),
                'work_days' => [1, 2, 3, 4, 5],
                'busy_slots' => [],
                'is_generated' => true, 'is_active' => true,
            ],
        );

        return $dana;
    }

    /** The fence and deck trades, with the pro's rate for each. */
    private function giveTheTrades(Company $company, User $dana): void
    {
        foreach ([['Fence Installation/Repair', 65], ['Deck Building/Repair', 70]] as [$name, $rate]) {
            $subtype = SpecialtySubtype::where('name', $name)->first();
            if (($subtype === null)) {
                continue;
            }

            $company->specialtySubtypes()->syncWithoutDetaching([$subtype->id]);

            $skill = Skill::firstOrCreate(['name' => $name]);
            UserSkill::updateOrCreate(
                ['user_id' => $dana->id, 'skill_id' => $skill->id],
                [
                    'specialty_subtype_id' => $subtype->id,
                    'hourly_rate' => $rate, 'suggested_rate' => $rate,
                    'experience_level' => 'expert', 'level' => 3,
                ],
            );
        }
    }

    private function client(): User
    {
        return User::updateOrCreate(
            ['email' => 'nora.ellis@example.test'],
            [
                'first_name' => 'Nora', 'last_name' => 'Ellis',
                'password' => Hash::make(self::PASSWORD),
                'phone' => '+1 (228) 555-0177',
                'is_active' => true, 'email_verified_at' => now(),
            ],
        );
    }
}
