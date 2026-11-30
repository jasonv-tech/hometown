<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Actions\Appointments\CompleteAppointmentAction;
use App\Actions\Appointments\ReassignAppointmentAction;
use App\Actions\Appointments\UpdateAppointmentStatusAction;
use App\Actions\Chat\OpenAppointmentThreadAction;
use App\Enums\AppointmentStatus;
use App\Enums\CancellationReason;
use App\Exceptions\Domain\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Support\AdminAppointmentChats;
use App\Http\Support\AdminAppointmentList;
use App\Http\Support\AdminAppointmentPage;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\Company;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        $query = AdminAppointmentList::query($request);
        $counts = AdminAppointmentList::counts($query);
        $appointments = $query->latest('scheduled_at')->paginate(25)->withQueryString();

        return Inertia::render('appointments/index', [
            'appointments' => [
                'data' => AdminAppointmentList::rows(array_values($appointments->items())),
                'meta' => [
                    'current_page' => $appointments->currentPage(),
                    'last_page' => $appointments->lastPage(),
                    'per_page' => $appointments->perPage(),
                    'total' => $appointments->total(),
                ],
            ],
            'counts' => $counts,
            'filters' => [...$request->only(['q', 'status', 'date_from', 'date_to']), 'include_tests' => $request->boolean('include_tests')],
        ]);
    }

    public function show(Appointment $appointment): Response
    {
        return Inertia::render('appointments/detail', AdminAppointmentPage::props($appointment));
    }

    /**
     * Cancelling and completing go through the same actions as the portals, so the customer and the pro hear about it
     * and a finished job earns its XP. The emails and texts read who ended it; why stays on the record for the team.
     */
    public function transition(Request $request, Appointment $appointment, UpdateAppointmentStatusAction $action): RedirectResponse
    {
        Validator::validate($request->all(), [
            'status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:500', Rule::requiredIf(in_array($request->input('status'), ['cancelled', 'declined'], true))],
        ]);

        $target = AppointmentStatus::tryFrom($request->string('status')->toString());
        $current = AppointmentStatus::fromStored($appointment->status);
        abort_if(! $target instanceof AppointmentStatus || ! $current instanceof AppointmentStatus, 422, 'Unknown status.');
        abort_unless($current->canTransitionTo($target), 422, "Cannot go from {$current->label()} to {$target->label()}.");

        $refused = $this->whyNot($appointment, $target);
        if ($refused !== null) {
            return back()->with('error', $refused);
        }

        $reason = match ($target) {
            AppointmentStatus::Declined => CancellationReason::TeamDeclined,
            AppointmentStatus::Cancelled => $appointment->isToClose() ? CancellationReason::TeamSaysItDidNotHappen : CancellationReason::TeamCancelled,
            default => null,
        };
        if ($target === AppointmentStatus::Declined) {
            // A decline is never refused, and the customer's notice reads its reason; a cancellation keeps it only if it goes through.
            $appointment->forceFill(['cancellation_reason' => $reason])->save();
        }

        try {
            match ($target) {
                AppointmentStatus::Cancelled => resolve(CancelAppointmentAction::class)->execute($appointment->id, $this->actor($request), $reason),
                AppointmentStatus::Completed => resolve(CompleteAppointmentAction::class)->execute($appointment->id),
                default => $action->execute($appointment->id, $target),
            };
        } catch (DomainException|AuthorizationException $refusal) {
            return back()->with('error', $refusal->getMessage());
        }

        if ($reason !== null) {
            $appointment->setMeta('team_note', trim($request->string('reason')->toString()));
        }

        return back()->with('success', "Status changed to {$target->label()}.");
    }

    /**
     * The team writes to the customer in the dispatch chat of a job of the admin company. A real pro's chat is private
     * and the team does not interject.
     */
    public function postClientChatMessage(Request $request, Appointment $appointment): RedirectResponse
    {
        $appointment->loadMissing('company:id,is_admin,owner_id');
        abort_unless($appointment->company?->is_admin === true, 403, 'Direct chat is only available for Hometown-fallback appointments.');
        Validator::validate($request->all(), ['message' => ['required', 'string', 'max:4000']]);

        // No dispatch chat yet (very old rows): the one the portal opens.
        $thread = AdminAppointmentChats::dispatchThread($appointment) ?? resolve(OpenAppointmentThreadAction::class)->execute($appointment);
        $sender = $this->actor($request);
        ChatMessage::query()->create([
            'thread_id' => $thread->id,
            'user_id' => $sender->id,
            'role' => 'assistant',
            'content' => $request->string('message')->toString(),
            'metadata' => ['sent_via' => 'admin_dashboard', 'sender_user_id' => $sender->id, 'sender_role' => $sender->role],
        ]);

        return back()->with('success', 'Message sent to the customer.');
    }

    /** Moves a job of the admin company to a real pro, or one approved pro's job to another. */
    public function assignContractor(Request $request, Appointment $appointment, ReassignAppointmentAction $reassign): RedirectResponse
    {
        Validator::validate($request->all(), [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        // Moving a job done or called off told three people something that isn't so.
        abort_unless($appointment->canGoToAnotherPro(), 422, 'Only a booking that is still ahead can go to another pro.');

        $company = Company::query()
            ->with('owner:id,first_name,last_name,email,is_contractor,contractor_verification_status,contractor_account_status')
            ->findOrFail($request->integer('company_id'));
        abort_unless($company->isDispatchable(), 422, "That contractor can't be assigned until they're active and verified.");

        $from = $reassign->execute($appointment, $company, $this->actor($request), $request->string('note')->toString());

        return back()->with('success', $from instanceof Company ? "Contractor reassigned to {$company->name}." : "{$company->name} already has this job.");
    }

    private function whyNot(Appointment $appointment, AppointmentStatus $target): ?string
    {
        if ($appointment->scheduled_at === null && in_array($target, [AppointmentStatus::Scheduled, AppointmentStatus::OnRoute, AppointmentStatus::Arrived, AppointmentStatus::InProgress], true)) {
            return 'This request has no time yet. The pro confirms it by giving it one.';
        }

        if ($target === AppointmentStatus::Declined && $appointment->isToClose()) {
            return $appointment->isPastDue() ? $appointment->offItsDayNote() : 'Its time has passed. Mark it done, or say it didn’t happen.';
        }

        return null;
    }
}
