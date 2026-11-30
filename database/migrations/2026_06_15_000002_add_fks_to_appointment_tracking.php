<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harden appointment_tracking: the original migration left appointment_id and contractor_id as plain unsignedBigInteger
 * with no referential integrity. Add the foreign keys (cascade on delete) so orphaned tracking rows can't linger after
 * an appointment or user is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Clear any orphans first so the FK can be added cleanly.
        DB::statement(
            'DELETE FROM appointment_tracking WHERE appointment_id NOT IN '
            .'(SELECT id FROM appointments)'
        );
        DB::statement(
            'DELETE FROM appointment_tracking WHERE contractor_id NOT IN '
            .'(SELECT id FROM users)'
        );

        // sqlite (test env) can't add foreign keys to an existing table.
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('appointment_tracking', function (Blueprint $table): void {
            $table->foreign('appointment_id')
                ->references('id')->on('appointments')
                ->cascadeOnDelete();
            $table->foreign('contractor_id')
                ->references('id')->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('appointment_tracking', function (Blueprint $table): void {
            $table->dropForeign(['appointment_id']);
            $table->dropForeign(['contractor_id']);
        });
    }
};
