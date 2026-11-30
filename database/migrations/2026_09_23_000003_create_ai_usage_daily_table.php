<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The events of one day added up, kept after the events are purged at 90
 * days. `0` means "no tenant" or "no user": MariaDB lets any number of NULLs
 * through a unique index, and the rollup would then insert the same day twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usage_daily', function (Blueprint $table): void {
            $table->id();
            $table->date('day');
            $table->string('purpose', 32);
            $table->unsignedBigInteger('api_tenant_id')->default(0);
            $table->unsignedBigInteger('user_id')->default(0);
            $table->unsignedInteger('calls')->default(0);
            $table->unsignedInteger('failed_calls')->default(0);
            $table->unsignedBigInteger('prompt_tokens')->default(0);
            $table->unsignedBigInteger('cached_tokens')->default(0);
            $table->unsignedBigInteger('completion_tokens')->default(0);
            $table->bigInteger('cost_micro_usd')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->unique(['day', 'purpose', 'api_tenant_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_daily');
    }
};
