<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moderation_events', function (Blueprint $table): void {
            $table->id();

            $table->nullableMorphs('content');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('type', ['text', 'image', 'mixed']);
            $table->enum('provider', [
                'openai_moderation',
                'openai_vision',
                'deepseek',
                'manual',
            ]);
            $table->string('model')->nullable();

            $table->decimal('score', 5, 4)->nullable();
            $table->json('classifications')->nullable();
            $table->json('flags')->nullable();

            $table->enum('action', [
                'approved',
                'rejected',
                'flagged_for_review',
                'overridden_approve',
                'overridden_reject',
            ])->index();

            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('low');

            $table->string('request_hash', 64)->nullable()->index();

            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedInteger('cost_estimate_cents')->nullable();

            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['author_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_events');
    }
};
