<?php

declare(strict_types=1);

use App\Enums\CancellationReason;
use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * appointments.cancellation_reason holds a code (App\Enums\CancellationReason), which the emails and the panel read.
 * Free text an admin typed there moves to the appointment's team_note, where the panel reads it, and the row gets the
 * code for who ended it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Every code the enum has: a list kept here missed pro_cancelled, and a second run turned
        // each of the pro's cancellations into the team's.
        $codes = array_column(CancellationReason::cases(), 'value');

        DB::table('appointments')
            ->whereNotNull('cancellation_reason')
            ->whereNotIn('cancellation_reason', $codes)
            ->orderBy('id')
            ->get(['id', 'status', 'cancellation_reason'])
            ->each(function (object $row): void {
                $note = trim(Typed::string($row->cancellation_reason));
                if ($note !== '') {
                    DB::table('metas')->updateOrInsert(
                        ['metable_type' => 'appointment', 'metable_id' => $row->id, 'key' => 'team_note'],
                        ['value' => $note, 'created_at' => now(), 'updated_at' => now()],
                    );
                }

                DB::table('appointments')->where('id', $row->id)->update([
                    'cancellation_reason' => $row->status === 'declined' ? 'team_declined' : 'team_cancelled',
                ]);
            });
    }

    public function down(): void
    {
        // Not reversible: the codes are what every reader expects.
    }
};
