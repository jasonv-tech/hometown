<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->string('to', 20);
            $table->string('from', 20);
            $table->string('provider_message_id')->nullable()->unique();
            $table->string('status', 20)->default('queued');
            $table->string('direction', 10)->default('outbound');
            $table->text('body');
            $table->json('media_urls')->nullable();
            $table->json('event_history')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'direction']);
            $table->index('to');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
    }
};
