<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Live "Uber-style" en-route tracking for appointments: the contractor pushes
 * their position while heading to a job, the customer polls it to watch them
 * approach with a live ETA. One row per appointment (latest position upserted).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_tracking', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('contractor_id');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('heading', 6, 2)->nullable();
            $table->decimal('speed_mps', 8, 2)->nullable();
            // 'en_route' while sharing, 'arrived' when done, 'stopped' to end.
            $table->string('status', 16)->default('en_route');
            $table->unsignedInteger('eta_seconds')->nullable();
            $table->decimal('distance_meters', 12, 2)->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();

            $table->unique('appointment_id');
            $table->index('contractor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_tracking');
    }
};
