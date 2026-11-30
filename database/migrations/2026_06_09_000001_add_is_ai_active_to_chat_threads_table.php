<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The mobile app's "take over from AI" toggle persists here. Defaults to
     * true: the AI handles every thread until the contractor takes over.
     */
    public function up(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->boolean('is_ai_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->dropColumn('is_ai_active');
        });
    }
};
