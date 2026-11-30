<?php

declare(strict_types=1);

// database/migrations/2025_10_14_000001_add_ai_generating_count_to_chat_threads.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->unsignedSmallInteger('ai_generating_count')->default(0)->after('is_ai_generating');
        });
    }

    public function down(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->dropColumn('ai_generating_count');
        });
    }
};
