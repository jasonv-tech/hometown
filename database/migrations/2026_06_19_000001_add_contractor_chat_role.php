<?php

declare(strict_types=1);

use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add a 'contractor' value to chat_messages.role so a contractor's own SMS messages are distinguishable from the
 * customer's (both were stored as 'user', so the app rendered the contractor on the customer's side). More in
 * docs/internal/audit/2026_06_19_000001_add_contractor_chat_role.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            // sqlite: rebuild the varchar+CHECK enum, then run the backfill
            // portably (UPDATE ... JOIN is MySQL-only syntax).
            Schema::table('chat_messages', function (Blueprint $table): void {
                $table->enum('role', ['user', 'assistant', 'system', 'contractor'])->default('user')->change();
            });

            DB::table('chat_messages')
                ->where('role', 'user')
                ->whereNotNull('user_id')
                ->whereIn('thread_id', function (QueryBuilder $query): void {
                    $query->select('id')->from('chat_threads')->where('origin_type', 'sms');
                })
                ->update(['role' => 'contractor']);

            return;
        }

        DB::statement(
            "ALTER TABLE chat_messages MODIFY role ENUM('user','assistant','system','contractor') NOT NULL DEFAULT 'user'"
        );

        DB::statement(<<<'SQL'
            UPDATE chat_messages m
            JOIN chat_threads t ON t.id = m.thread_id
            SET m.role = 'contractor'
            WHERE t.origin_type = 'sms'
              AND m.role = 'user'
              AND m.user_id IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        // Collapse contractor rows back to 'user' before narrowing the ENUM.
        DB::statement("UPDATE chat_messages SET role = 'user' WHERE role = 'contractor'");

        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('chat_messages', function (Blueprint $table): void {
                $table->enum('role', ['user', 'assistant', 'system'])->default('user')->change();
            });

            return;
        }

        DB::statement(
            "ALTER TABLE chat_messages MODIFY role ENUM('user','assistant','system') NOT NULL DEFAULT 'user'"
        );
    }
};
