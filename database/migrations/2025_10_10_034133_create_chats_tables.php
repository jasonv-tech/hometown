<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createThreadsAndParticipants();
        $this->createMessagesAndReads();
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_contexts');
        Schema::dropIfExists('chat_reads');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_participants');
        Schema::dropIfExists('chat_threads');
    }

    private function createThreadsAndParticipants(): void
    {
        Schema::create('chat_threads', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->nullableMorphs('origin');
            $table->boolean('is_ai_chat')->default(false)->index();
            $table->string('ai_price_hint')->nullable();
            $table->decimal('ai_budget', 12, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('chat_participants', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['thread_id', 'user_id']);
        });
    }

    private function createMessagesAndReads(): void
    {
        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('role', ['user', 'assistant', 'system'])->default('user');
            $table->longText('content');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['thread_id', 'created_at']);
        });
        Schema::create('chat_reads', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['thread_id', 'user_id']);
        });
        Schema::create('chat_contexts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant', 'system']);
            $table->text('content');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['thread_id', 'created_at']);
        });
    }
};
