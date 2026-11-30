<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile-app estimate store (the AI photo estimator output + manual quotes).
 * Mirrors the Flutter Drift `estimates` table, scoped per user, last-write-wins
 * via updated_at_ms. Kept separate from the web `quotes` model.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_estimates', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id')->nullable();
            $table->uuid('job_client_id')->nullable();
            $table->uuid('customer_client_id')->nullable();

            $table->string('status', 20)->default('draft');
            $table->string('service_title');
            $table->text('service_description')->nullable();
            $table->decimal('labor_total', 10, 2)->default(0);
            $table->decimal('materials_total', 10, 2)->default(0);
            $table->decimal('markup_pct', 5, 4)->default(0.15);
            $table->decimal('price_min', 10, 2)->nullable();
            $table->decimal('price_max', 10, 2)->nullable();
            $table->string('confidence', 12)->default('medium');
            $table->json('materials')->nullable();

            $table->unsignedBigInteger('updated_at_ms');
            $table->timestamp('sent_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'client_id'], 'app_estimates_user_client_unique');
            $table->index(['user_id', 'updated_at_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_estimates');
    }
};
