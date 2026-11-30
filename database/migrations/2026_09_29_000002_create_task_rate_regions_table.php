<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A task as it reads in another region: each column left null keeps the base
 * row's value, and rates are in the region's currency. Only an approved row
 * prices anything (App\Services\Pricing\RegionalRates).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_rate_regions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_rate_id')->constrained('task_rates')->cascadeOnDelete();
            $table->string('region_code', 16);
            $table->foreign('region_code')->references('code')->on('pricing_regions');
            $table->decimal('setup_hours', 6, 2)->nullable();
            $table->decimal('hours_per_unit', 8, 4)->nullable();
            $table->decimal('min_hours', 6, 2)->nullable();
            $table->decimal('hourly_band_min', 8, 2)->nullable();
            $table->decimal('hourly_band_max', 8, 2)->nullable();
            $table->decimal('typical_hourly', 8, 2)->nullable();
            $table->char('currency', 3);
            $table->string('status', 20)->default('seed');
            $table->text('source_url')->nullable();
            $table->decimal('confidence', 3, 2)->nullable();
            $table->timestamp('researched_at')->nullable();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approval_mode', 12)->nullable();
            $table->timestamps();
            $table->unique(['task_rate_id', 'region_code']);
            $table->index(['region_code', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_rate_regions');
    }
};
