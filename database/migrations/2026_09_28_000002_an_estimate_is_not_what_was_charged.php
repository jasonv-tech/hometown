<?php

declare(strict_types=1);

use App\Models\Appointment;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Homie books a job at the low end of its estimate, so it has a figure while it is ahead. More in
 * docs/internal/audit/2026_09_28_000002_an_estimate_is_not_what_was_charged.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')
            ->where('status', 'completed')
            ->whereNotNull('price_min')
            ->whereNotNull('price_max')
            ->whereColumn('price_max', '>', 'price_min')
            ->whereColumn('price', 'price_min')
            ->whereNotExists(fn (QueryBuilder $final): Illuminate\Database\Query\Builder => $final->from('metas')
                ->whereColumn('metas.metable_id', 'appointments.id')
                ->whereIn('metas.metable_type', ['appointment', Appointment::class])
                ->where('metas.key', 'price_is_final'))
            ->update(['price' => null]);
    }

    /** Not reversible: the figure was Homie's low end, a guess, and it is not kept to put back. */
    public function down(): void {}
};
