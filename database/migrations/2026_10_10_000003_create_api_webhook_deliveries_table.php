<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_event_id')->constrained('api_events')->cascadeOnDelete();
            $table->foreignId('endpoint_id')->constrained('api_webhook_endpoints')->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->string('response_excerpt', 255)->nullable();
            $table->string('error', 255)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['endpoint_id', 'created_at']);
            $table->index('api_event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_webhook_deliveries');
    }
};
