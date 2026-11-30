<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every customer record sat at "lead" whatever their jobs said: nothing moved the stage. From now on a booking and a
 * finished job move it; this brings the existing records to where their jobs already are. More in
 * docs/internal/audit/2026_09_26_000001_customer_stages_follow_their_jobs.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        $withJobs = fn (array $statuses): Illuminate\Database\Query\Builder => DB::table('appointments')
            ->whereNotNull('customer_id')
            ->whereIn('status', $statuses)
            ->select('customer_id');

        DB::table('customers')
            ->where('lifecycle_stage', 'lead')
            ->whereIn('id', $withJobs(['completed']))
            ->update(['lifecycle_stage' => 'customer']);

        // Ahead as Appointment::scopeAhead has it: under way, booked from the start of
        // the business's day, or a request still waiting for a time.
        $today = today()->setTimezone(Typed::string(config('app.timezone'), 'UTC'));
        $ahead = DB::table('appointments')
            ->whereNotNull('customer_id')
            ->where(fn (Builder $q): Illuminate\Database\Query\Builder => $q->whereIn('status', ['on_route', 'arrived', 'in_progress'])
                ->orWhere(fn (Builder $q): Illuminate\Database\Query\Builder => $q->whereIn('status', ['pending', 'scheduled', 'rescheduled'])->where('scheduled_at', '>=', $today))
                ->orWhere(fn (Builder $q): Illuminate\Database\Query\Builder => $q->where('status', 'pending')->whereNull('scheduled_at')))
            ->select('customer_id');

        DB::table('customers')
            ->whereIn('lifecycle_stage', ['lead', 'customer'])
            ->whereIn('id', $ahead)
            ->update(['lifecycle_stage' => 'active']);
    }

    /** The earlier stage was always "lead", and nothing records which rows this moved. */
    public function down(): void {}
};
