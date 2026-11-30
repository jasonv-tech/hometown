<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->foreignId('appointment_id')
                ->nullable()
                ->after('ai_budget')
                ->constrained('appointments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('appointment_id');
        });
    }
};
