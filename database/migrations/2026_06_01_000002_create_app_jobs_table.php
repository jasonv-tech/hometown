<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile-app job store. Mirrors the Flutter Drift `jobs` table. Scoped per user
 * with last-write-wins via updated_at_ms. The optional app_customer_id links a
 * job to a synced customer row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_jobs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id')->nullable();

            $table->foreignId('app_customer_id')
                ->nullable()
                ->constrained('app_customers')
                ->nullOnDelete();

            // One of estimated, scheduled, inProgress, completed and cancelled
            $table->string('status', 20)->default('scheduled');

            $table->string('service_title');
            $table->text('service_description')->nullable();
            $table->string('service_intent')->nullable();

            $table->decimal('price_min', 10, 2)->nullable();
            $table->decimal('price_max', 10, 2)->nullable();
            $table->decimal('labor_total', 10, 2)->nullable();
            $table->decimal('materials_total', 10, 2)->nullable();
            $table->decimal('materials_markup_pct', 5, 4)->default(0.15);
            $table->unsignedInteger('duration_minutes')->nullable();

            $table->timestamp('scheduled_at')->nullable();
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->unsignedBigInteger('updated_at_ms');

            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'client_id'], 'app_jobs_user_client_unique');
            $table->index(['user_id', 'status', 'scheduled_at']);
            $table->index(['user_id', 'updated_at_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_jobs');
    }
};
