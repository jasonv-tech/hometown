<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per call to the model, failed calls included. Never the text: the row says who, why, how much and how long,
 * and `request_hash` lets two identical requests be recognised without storing either. The composite indexes are
 * declared before the foreign keys so MariaDB uses them for the constraints instead of adding one more index per key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usage_events', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('occurred_at')->index();
            $table->string('purpose', 32);
            $table->string('provider', 24);
            $table->string('model', 64);
            $table->string('model_version', 64)->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('cached_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->bigInteger('cost_micro_usd')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->boolean('success');
            $table->string('error_code', 40)->nullable();
            // No foreign key until E2 creates the tables they point to.
            $table->unsignedBigInteger('api_tenant_id')->nullable();
            $table->unsignedBigInteger('api_estimate_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('chat_thread_id')->nullable();
            $table->string('trace_id', 64)->nullable()->index();
            $table->string('request_hash', 64)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'occurred_at']);
            $table->index(['purpose', 'occurred_at']);
            $table->index(['api_tenant_id', 'occurred_at']);
            $table->index('company_id');
            $table->index('chat_thread_id');

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete();
            $table->foreign('chat_thread_id')->references('id')->on('chat_threads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_events');
    }
};
