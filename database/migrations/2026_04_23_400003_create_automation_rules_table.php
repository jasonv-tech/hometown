<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->string('trigger_event');
            $table->json('trigger_conditions')->nullable();
            $table->unsignedInteger('delay_seconds')->default(0);
            $table->json('actions');
            $table->text('description')->nullable();
            $table->string('recipe_key', 80)->nullable();
            $table->timestamps();

            $table->index(['company_id', 'trigger_event', 'is_active']);
        });

        Schema::create('automation_executions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rule_id')->constrained('automation_rules')->cascadeOnDelete();
            $table->uuid('event_id');
            $table->string('status', 20)->default('queued');
            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('ran_at')->nullable();
            $table->timestamps();

            $table->unique(['rule_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_executions');
        Schema::dropIfExists('automation_rules');
    }
};
