<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Company;
use App\Models\SpecialtySubtype;
use App\Support\Typed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AssignAllSpecialtiesToAdminCompaniesSeeder extends Seeder
{
    public function run(): void
    {
        $companies = Company::where('is_admin', true)->get();

        if ($companies->isEmpty()) {
            $this->command->warn('⚠️ No hay compañías admin registradas.');

            return;
        }

        $subtypes = SpecialtySubtype::pluck('id')->toArray();
        if (! Typed::given($subtypes)) {
            $this->command->warn('⚠️ No hay registros en specialty_subtypes.');

            return;
        }

        $this->command->info('Encontradas '.count($subtypes).' especialidades.');

        foreach ($companies as $company) {
            $this->command->info("Asignando especialidades a: {$company->name} (ID {$company->id})");

            $existing = DB::table('company_specialty_subtype')
                ->where('company_id', $company->id)
                ->pluck('specialty_subtype_id')
                ->toArray();

            $new = array_diff(array_map(Typed::int(...), $subtypes), array_map(Typed::int(...), $existing));
            $now = now();

            if ($new === []) {
                $this->command->line('🟢 Ya tenía todas las especialidades.');

                continue;
            }

            $insertData = array_map(fn (mixed $sid): array => [
                'company_id' => $company->id,
                'specialty_subtype_id' => $sid,
                'created_at' => $now,
                'updated_at' => $now,
            ], $new);

            DB::table('company_specialty_subtype')->insert($insertData);

            $this->command->info('✅ '.count($new).' especialidades nuevas asignadas.');
        }

        $this->command->info('🌟 Seeder completado correctamente.');
    }
}
