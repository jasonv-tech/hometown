<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency keys for the mobile outbox replay. When the device retries a
 * queued mutation, the server returns the cached response instead of applying
 * it twice. Rows older than 24h are pruned by a scheduled task.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_idempotency_keys', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('idempotency_key');
            $table->string('operation', 40);
            $table->json('response')->nullable();
            $table->unsignedSmallInteger('status_code')->default(200);
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key'], 'app_idem_user_key_unique');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_idempotency_keys');
    }
};
