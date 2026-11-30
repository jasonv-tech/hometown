<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\AppointmentStatus;
use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final readonly class DeleteAccountAction
{
    public function __construct(
        private AppointmentNotifier $notifications,
    ) {}

    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $calledOff = $this->callOffJobsAhead($user);
            // The other side hears about it once the account is gone: a deletion that fails leaves their job as it was, unannounced.
            DB::afterCommit(fn (): Collection => $calledOff->each(fn (Appointment $appointment) => $this->notifications->notifyCancelled($appointment, except: $user)));

            if (($user->profile_picture ?? '') !== '') {
                Storage::disk('public')->delete(Typed::string($user->profile_picture));
            }

            $user->addresses()->delete();
            $user->receivedNotifications()->delete();
            $user->sentNotifications()->delete();
            $user->tokens()->delete();
            DeviceToken::where('user_id', $user->id)->delete();

            if (($user->is_contractor === true) && ($user->company !== null)) {
                $user->company->specialtySubtypes()->detach();
                $user->company->delete();
            }

            $user->forceFill([
                'email' => 'deleted+'.$user->id.'@hometown.local',
                'phone' => null,
                'google_id' => null,
                'apple_sub' => null,
                'first_name' => 'Deleted',
                'last_name' => 'user',
                'profile_picture' => null,
            ])->save();

            $user->delete();
        });
    }

    /**
     * A customer who leaves would otherwise stand up a pro who is still coming, and a pro who leaves would stand up
     * their customers. Each job whose hour is still ahead is cancelled, and the other side is told after the deletion
     * commits; the person leaving is not. More in docs/internal/audit/DeleteAccountAction.md.
     *
     * @return Collection<int, Appointment> the jobs called off
     */
    private function callOffJobsAhead(User $user): Collection
    {
        $companyId = $user->is_contractor === true ? $user->company?->id : null;

        return Appointment::query()
            // A request still waiting for a time is called off too: the pro could confirm it for nobody.
            ->where(fn (Builder $q): Builder => $q->stillToCome()->orWhere(fn (Builder $q): \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder => $q->where('status', 'pending')->whereNull('scheduled_at')))
            ->whereNotIn('status', Appointment::UNDER_WAY)
            ->where(fn (Builder $q): Builder => $q->where('user_id', $user->id)
                ->when($companyId, fn (Builder $q): Builder => $q->orWhere('company_id', $companyId)))
            ->with(['user', 'company.owner'])
            ->get()
            ->each(fn (Appointment $appointment): bool => $appointment->update([
                'status' => AppointmentStatus::Cancelled->value,
                'cancellation_reason' => CancellationReason::AccountDeleted,
            ]))
            ->toBase();
    }
}
