<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile-app receipt + mileage metadata stores. The app pushed these through its outbox to endpoints that didn't exist
 * (silent 404 loss). Mirrors the Flutter Drift tables, scoped per user, last-write-wins via updated_at_ms. Receipt
 * photos stay on-device; only metadata syncs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_receipts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id')->nullable();
            $table->uuid('job_client_id')->nullable();

            $table->string('vendor')->nullable();
            $table->decimal('total_cents', 12, 2)->nullable();
            $table->json('items')->nullable();
            $table->timestamp('captured_at')->nullable();

            $table->unsignedBigInteger('updated_at_ms');
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'client_id'], 'app_receipts_user_client_unique');
            $table->index(['user_id', 'updated_at_ms']);
        });

        Schema::create('app_mileage_logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id')->nullable();
            $table->uuid('job_client_id')->nullable();

            $table->decimal('miles', 8, 1)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('updated_at_ms');
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'client_id'], 'app_mileage_user_client_unique');
            $table->index(['user_id', 'updated_at_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_mileage_logs');
        Schema::dropIfExists('app_receipts');
    }
};
