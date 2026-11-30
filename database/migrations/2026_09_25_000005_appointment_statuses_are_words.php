<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Appointment statuses are the words the rest of the system reads (App\Enums\AppointmentStatus). More in
 * docs/internal/audit/2026_09_25_000005_appointment_statuses_are_words.md.
 */
return new class extends Migration
{
    private const array WORDS = [
        '0' => 'pending',
        '1' => 'scheduled',
        '2' => 'scheduled',
        '3' => 'declined',
        '4' => 'in_progress',
        '5' => 'completed',
        '6' => 'cancelled',
        // The words of the first appointments migration.
        'accepted' => 'scheduled',
        'confirmed' => 'scheduled',
        'work_started' => 'in_progress',
        'work_complete' => 'completed',
        'finished' => 'completed',
        // What the chat wrote when it moved a job; a move now keeps it "scheduled".
        'rescheduled' => 'scheduled',
    ];

    public function up(): void
    {
        // 2 and "accepted" were a booking the pro accepted: that is accepted_at now, not a status.
        DB::table('appointments')->whereIn('status', ['2', 'accepted'])->whereNull('accepted_at')->update(['accepted_at' => DB::raw('updated_at')]);

        foreach (self::WORDS as $number => $word) {
            // PHP turns the keys into integers; compared as a number, MariaDB
            // casts every 'cancelled' to DECIMAL and the statement fails.
            DB::table('appointments')->where('status', (string) $number)->update(['status' => $word]);
        }
    }

    public function down(): void
    {
        // Not reversible: the words are what every reader expects.
    }
};
