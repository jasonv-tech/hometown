<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tenant_task_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('environment', 8);
            $table->foreignId('task_rate_id')->constrained('task_rates')->cascadeOnDelete();
            $table->decimal('hourly_rate', 8, 2)->nullable();
            $table->decimal('setup_hours', 6, 2)->nullable();
            $table->decimal('hours_per_unit', 8, 4)->nullable();
            $table->decimal('min_hours', 6, 2)->nullable();
            $table->timestamps();
            $table->unique(['api_tenant_id', 'environment', 'task_rate_id'], 'api_tenant_task_rates_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tenant_task_rates');
    }
};
