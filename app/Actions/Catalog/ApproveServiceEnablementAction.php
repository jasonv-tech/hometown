<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Catalog\ServiceEnablementRequest;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Models\TaskRate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Approving a proposed service makes it bookable and priced: a subtype under its specialty, a base row with the
 * hours the reviewer sets, a row for each region approved by hand, and the pro's company linked to it. Nothing is
 * researched (ADR-E2-09).
 */
final readonly class ApproveServiceEnablementAction
{
    /** @param array{trade: string, action: string, setup_hours: float, hours_per_unit: float, min_hours: float, crew_size: int, hourly_band_min: float, hourly_band_max: float, typical_hourly: float} $hours */
    public function execute(ServiceEnablementRequest $request, User $reviewer, array $hours): ServiceEnablementRequest
    {
        return DB::transaction(static function () use ($request, $reviewer, $hours): ServiceEnablementRequest {
            $specialty = Specialty::query()->where('slug', $request->specialty_slug)->firstOrFail();
            $subtype = SpecialtySubtype::query()->firstOrCreate(['specialty_id' => $specialty->id, 'name' => $request->proposed_name], ['tags' => [Str::slug($request->proposed_name)]]);
            $slug = $request->specialty_slug.'.'.Str::slug($hours['trade']).'.'.Str::slug($hours['action']);
            $rate = TaskRate::query()->updateOrCreate(['slug' => $slug], [
                'trade' => Str::slug($hours['trade']), 'action' => Str::slug($hours['action']), 'specialty_slug' => $request->specialty_slug, 'unit' => $request->unit,
                'setup_hours' => $hours['setup_hours'], 'hours_per_unit' => $hours['hours_per_unit'], 'min_hours' => $hours['min_hours'], 'crew_size' => $hours['crew_size'],
                'hourly_band_min' => $hours['hourly_band_min'], 'hourly_band_max' => $hours['hourly_band_max'], 'typical_hourly' => $hours['typical_hourly'],
                'status' => 'approved', 'notes' => 'Approved '.now()->toDateString().' by '.$reviewer->email.' from service request '.$request->public_id.'.',
            ]);
            $regions = DB::table('pricing_regions')->whereIn('code', $request->regions)->get(['code', 'currency']);
            foreach ($regions as $region) {
                DB::table('task_rate_regions')->updateOrInsert(['task_rate_id' => $rate->id, 'region_code' => $region->code], [
                    'currency' => $region->currency, 'status' => 'approved', 'approved_by_user_id' => $reviewer->id, 'approval_mode' => 'manual',
                    'hourly_band_min' => $hours['hourly_band_min'], 'hourly_band_max' => $hours['hourly_band_max'], 'typical_hourly' => $hours['typical_hourly'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            if ($request->company_id !== null) {
                DB::table('company_specialty_subtype')->insertOrIgnore(['company_id' => $request->company_id, 'specialty_subtype_id' => $subtype->id, 'created_at' => now(), 'updated_at' => now()]);
            }

            $request->forceFill(['status' => 'approved', 'reviewer_id' => $reviewer->id, 'created_subtype_id' => $subtype->id, 'created_task_rate_ids' => [$rate->id]])->save();

            return $request;
        });
    }
}
