<?php

declare(strict_types=1);

use App\Models\Appointment;
use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Appointment threads were written with the class name as origin_type while the morph map looks for 'appointment', so
 * the portal never found a thread and opened another one on every visit, with nobody in it. More in
 * docs/internal/audit/2026_09_25_000004_one_thread_per_appointment_with_both_people.md.
 */
return new class extends Migration
{
    private const string CLASS_NAME = Appointment::class;

    private const string ALIAS = 'appointment';

    public function up(): void
    {
        $appointmentIds = DB::table('chat_threads')
            ->whereIn('origin_type', [self::CLASS_NAME, self::ALIAS])
            ->where('is_ai_chat', false)
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('origin_id');

        foreach ($appointmentIds as $appointmentId) {
            DB::transaction(fn () => $this->keepOneThread(Typed::int($appointmentId)));
        }

        // Whatever is left under the class name (assistant or deleted threads) takes the alias too.
        DB::table('chat_threads')->where('origin_type', self::CLASS_NAME)->update(['origin_type' => self::ALIAS]);
    }

    public function down(): void
    {
        // Not reversible: merged messages keep their new thread.
    }

    private function keepOneThread(int $appointmentId): void
    {
        $threads = DB::table('chat_threads')
            ->whereIn('origin_type', [self::CLASS_NAME, self::ALIAS])
            ->where('origin_id', $appointmentId)
            ->where('is_ai_chat', false)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->pluck('id');

        $withPeople = DB::table('chat_participants')->whereIn('thread_id', $threads)->distinct()->pluck('thread_id');
        $keep = Typed::int($withPeople->min() ?? $threads->first());
        $others = $threads->reject(fn (mixed $id): bool => Typed::int($id) === $keep)->values();

        if ($others->isNotEmpty()) {
            DB::table('chat_messages')->whereIn('thread_id', $others)->update(['thread_id' => $keep]);
            DB::table('chat_threads')->whereIn('id', $others)->update(['deleted_at' => now()]);
        }

        $appointment = DB::table('appointments')->where('id', $appointmentId)->first(['id', 'user_id', 'company_id']);
        $owner = $appointment !== null ? DB::table('companies')->where('id', $appointment->company_id)->value('owner_id') : null;
        $people = collect([$appointment?->user_id, $owner])->filter()->values();
        // Exactly the customer and the pro who owns the job: a pro it was moved away
        // from kept getting every message. Back office stays.
        if ($people->isNotEmpty()) {
            DB::table('chat_participants')->where('thread_id', $keep)
                ->whereNotIn('user_id', $people)
                ->whereNotIn('user_id', $this->backOffice())
                ->delete();
        }

        $this->addPeople($keep, $people);

        DB::table('chat_threads')->where('id', $keep)->update(array_filter([
            'origin_type' => self::ALIAS,
            // The appointment id is a foreign key: only when the appointment is still there.
            'appointment_id' => $appointment?->id,
        ], static fn (mixed $v): bool => ! in_array($v, [null, '', false], true)));
    }

    /**
     * The team's accounts, by their own column or a role in user_roles. The list is
     * copied here so this migration reads the same whatever the model says later.
     */
    private function backOffice(): Builder
    {
        $roles = ['admin', 'super_admin', 'sales_rep', 'support', 'listings_manager', 'appointments_manager'];

        return DB::table('users')->select('id')->whereIn('role', $roles)
            ->union(
                DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->whereIn('roles.slug', $roles)->select('user_roles.user_id as id')
            );
    }

    /** @param  Collection<int, mixed>  $userIds */
    private function addPeople(int $threadId, Collection $userIds): void
    {
        foreach ($userIds->filter()->unique() as $userId) {
            $in = DB::table('chat_participants')->where('thread_id', $threadId)->where('user_id', $userId)->exists();
            if (! $in) {
                DB::table('chat_participants')->insert([
                    'thread_id' => $threadId, 'user_id' => $userId, 'joined_at' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }
};
