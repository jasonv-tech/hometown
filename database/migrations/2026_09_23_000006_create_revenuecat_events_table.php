<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every RevenueCat event by its id (ADR-24), written before it is applied. A
 * delivery RevenueCat retries is answered `duplicate` without touching the
 * user. Pruned at 90 days (`revenuecat:events:prune`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenuecat_events', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('type', 40);
            $table->string('app_user_id', 64)->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();

            $table->index(['app_user_id', 'received_at']);
            $table->index('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenuecat_events');
    }
};
