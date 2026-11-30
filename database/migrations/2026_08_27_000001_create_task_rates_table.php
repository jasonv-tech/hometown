<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hours, not dollars. Every price this product has ever quoted came out of prose inside a prompt, with worked examples
 * next to it, and the model treated those examples as answers. More in
 * docs/internal/audit/2026_08_27_000001_create_task_rates_table.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_rates', function (Blueprint $table): void {
            $table->id();

            // The key is the platform's own slug, never specialty_subtype_id: the specialty seeder deletes and re-inserts
            // its rows, so those ids change under anything that stores them.
            $table->string('slug', 120)->unique();

            // fence, deck, drywall, painting…
            $table->string('trade', 48)->index();
            // install, repair, replace, clean, paint…
            $table->string('action', 32)->index();
            $table->string('specialty_slug', 64)->nullable()->index();

            // linear_foot, sq_ft, each, room, hour, visit
            $table->string('unit', 24);

            // hours = setup_hours + (quantity x hours_per_unit), floored at min_hours. Two parameters instead of one
            // because the real data is not linear: the guidelines put 40ft at 16-20h and 100ft at 28-36h, which is 0.45
            // h/ft shrinking to 0.32 h/ft. More in docs/internal/audit/2026_08_27_000001_create_task_rates_table.md.
            $table->decimal('setup_hours', 6, 2)->default(0);
            $table->decimal('hours_per_unit', 8, 4);
            $table->decimal('min_hours', 6, 2)->default(1);

            // Man-hours are independent of crew size. Crew only changes how long
            // the calendar is blocked, never what the work costs.
            $table->unsignedTinyInteger('crew_size')->default(1);

            // The guard that catches a mis-matched row even when a row exists, LaborFloor generalised per task. A fence
            // quote implying $12/hr or $400/hr is the wrong row, not a bargain.
            $table->decimal('hourly_band_min', 8, 2)->nullable();
            $table->decimal('hourly_band_max', 8, 2)->nullable();

            // What this trade normally charges, for a contractor who has not set a rate. Kept separate from the band on
            // purpose: the floor is the number that looks *wrong*, not the number that is *usual*. More in
            // docs/internal/audit/2026_08_27_000001_create_task_rates_table.md.
            $table->decimal('typical_hourly', 8, 2)->nullable();

            // seed: from the shipped guidelines; candidate: found by research, not quoted until approved; approved: a
            // person with the trade knowledge signed off
            $table->enum('status', ['seed', 'candidate', 'approved'])->default('seed')->index();

            // The job in words, for the search that keeps this row current. More in
            // docs/internal/audit/2026_08_27_000001_create_task_rates_table.md.
            $table->string('research_query', 255)->nullable();

            // Free text written by a model, and five URLs of real length come to 497 bytes of a 512 limit. With strict
            // mode on, the sixth throws rather than truncating, and the retry pays for the API again.
            $table->text('source_url')->nullable();
            $table->decimal('confidence', 3, 2)->nullable();
            $table->timestamp('researched_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            // The resolver looks up by trade+action first and falls back to the trade's parent row, so this pair is the
            // hot path. More in docs/internal/audit/2026_08_27_000001_create_task_rates_table.md.
            $table->index(['trade', 'action', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_rates');
    }
};
