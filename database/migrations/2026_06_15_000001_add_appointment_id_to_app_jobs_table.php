<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links a contractor's app job to the consumer Appointment it fulfills, so the contractor can share live "Uber-style"
 * location for that appointment. Most contractor-only CRM jobs have no appointment, so the column is nullable; it's set
 * server-side when a contractor handles a consumer appointment (en route).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_jobs', function (Blueprint $table): void {
            $table->foreignId('appointment_id')
                ->nullable()
                ->after('app_customer_id')
                ->constrained('appointments')
                ->nullOnDelete();
            $table->index('appointment_id');
        });
    }

    public function down(): void
    {
        Schema::table('app_jobs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('appointment_id');
        });
    }
};
