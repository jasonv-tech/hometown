<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Typed;
use Database\Seeders\Data\SimplifiedIndustries;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SimplifiedSpecialtySeeder extends Seeder
{
    /**
     * 38 Core Industries with AI-friendly tags for the Hometown Workforce platform.
     * Each industry has tags that help the AI match user requests to the right contractors.
     */
    public function run(): void
    {

        // Mapping from old specialty slugs to new industry names

        DB::beginTransaction();

        try {
            // Step 1: Get existing company-specialty relationships before clearing
            $existingRelations = DB::table('company_specialty_subtype as cst')
                ->join('specialty_subtypes as ss', 'cst.specialty_subtype_id', '=', 'ss.id')
                ->join('specialties as s', 'ss.specialty_id', '=', 's.id')
                ->select('cst.company_id', 's.slug as specialty_slug', 'cst.skill_level')
                ->get();

            // Step 2: Clear existing data (subtypes first due to FK)
            DB::table('company_specialty_subtype')->delete();
            DB::table('specialty_subtypes')->delete();
            DB::table('specialties')->delete();

            // Step 3: Insert new specialties (categories) and subtypes (industries)
            $newSubtypeIds = [];

            foreach (SimplifiedIndustries::INDUSTRIES as $categoryName => $subtypes) {
                $specialtyId = DB::table('specialties')->insertGetId([
                    'name' => $categoryName,
                    'slug' => Str::slug($categoryName),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($subtypes as $subtype) {
                    $subtypeId = DB::table('specialty_subtypes')->insertGetId([
                        'specialty_id' => $specialtyId,
                        'name' => $subtype['name'],
                        'tags' => json_encode($subtype['tags']),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $newSubtypeIds[$subtype['name']] = (int) $subtypeId;
                }
            }

            // Step 4: Re-map existing company relationships to new industries
            foreach ($existingRelations as $relation) {
                $this->remap($relation, $newSubtypeIds);
            }

            DB::commit();

            $this->command->info('Successfully seeded 38 simplified industries across 8 categories.');
            $this->command->info('Existing contractor specialties have been migrated to the new structure.');

        } catch (Exception $exception) {
            DB::rollBack();
            $this->command->error('Failed to seed specialties: '.$exception->getMessage());
            throw $exception;
        }
    }

    /**
     * A company keeps its trade under the industry its old specialty became.
     *
     * @param  array<string, int>  $newSubtypeIds
     */
    private function remap(object $relation, array $newSubtypeIds): void
    {
        $subtypeId = $newSubtypeIds[SimplifiedIndustries::OLD_TO_NEW[Typed::string(data_get($relation, 'specialty_slug'))] ?? ''] ?? null;
        if ($subtypeId === null) {
            return;
        }

        $companyId = data_get($relation, 'company_id');
        if (DB::table('company_specialty_subtype')->where('company_id', $companyId)->where('specialty_subtype_id', $subtypeId)->exists()) {
            return;
        }

        DB::table('company_specialty_subtype')->insert([
            'company_id' => $companyId,
            'specialty_subtype_id' => $subtypeId,
            'skill_level' => data_get($relation, 'skill_level', 5),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
