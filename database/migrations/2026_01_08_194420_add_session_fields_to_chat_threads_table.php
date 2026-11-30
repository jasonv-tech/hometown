<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->string('session_id')->nullable()->after('id')->index();
            $table->boolean('is_guest')->default(false)->after('is_ai_chat');
            $table->timestamp('migrated_at')->nullable()->after('is_guest');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->dropIndex(['session_id']);
            $table->dropColumn(['session_id', 'is_guest', 'migrated_at']);
        });
    }
};
