<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->string('to');
            $table->string('from')->nullable();
            $table->string('provider_message_id')->nullable()->unique();
            $table->string('status', 20)->default('queued');
            $table->string('direction', 10)->default('outbound');
            $table->string('subject_line')->nullable();
            $table->text('body')->nullable();
            $table->json('event_history')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'direction']);
            $table->index('to');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_messages');
    }
};
