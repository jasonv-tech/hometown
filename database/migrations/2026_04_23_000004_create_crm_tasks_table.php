<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_tasks', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->text('description')->nullable();

            $table->foreignId('assignee_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('creator_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->string('priority', 10)->default('normal');
            $table->string('channel_hint', 10)->default('none');

            // Polymorphic subject (Customer, Deal, Appointment, Lead)
            $table->nullableMorphs('subject');

            $table->unsignedBigInteger('automation_rule_id')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'assignee_user_id', 'completed_at'], 'crm_tasks_assignee_completion');
            $table->index('due_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_tasks');
    }
};
