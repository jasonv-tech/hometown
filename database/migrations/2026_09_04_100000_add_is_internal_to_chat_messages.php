<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A line the contractor writes to the assistant that the customer never sees, as with a personal secretary. More in
 * docs/internal/audit/2026_09_04_100000_add_is_internal_to_chat_messages.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('chat_messages', 'is_internal')) {
                $table->boolean('is_internal')->default(false)->after('content');
                // Every customer-facing read filters on this, so it is worth
                // an index rather than a full scan per thread load.
                $table->index(['thread_id', 'is_internal']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table): void {
            if (Schema::hasColumn('chat_messages', 'is_internal')) {
                $table->dropIndex(['thread_id', 'is_internal']);
                $table->dropColumn('is_internal');
            }
        });
    }
};
