<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Actions\Appointments\CompleteAppointmentAction;
use App\Actions\Appointments\LinkContractorJobAction;
use App\Actions\Appointments\QuickBookAppointmentAction;
use App\Actions\Appointments\RateAppointmentAction;
use App\Actions\Appointments\RescheduleAppointmentAction;
use App\Actions\Appointments\UpdateAppointmentStatusAction;
use App\Enums\AppointmentStatus;
use App\Enums\CancellationReason;
use App\Exceptions\Domain\DomainException;
use App\Exceptions\RescheduleRefusedException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Services\GoogleCalendarService;
use App\Services\SchedulingService;
use App\Support\Typed;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/** The app's doors to a job: its customer sees, moves, cancels and rates it; its pro moves it along and closes it. */
final class AppointmentController extends Controller
{
    private const array SHOWN = ['listing', 'company.owner', 'user'];

    private const array BOOKED_WITH = ['listing', 'company', 'package'];

    public function __construct(private readonly AppointmentNotifier $notices) {}

    /** The jobs the customer booked, each with its business's name, which the app's schedule shows; one booked by text is the pro's business. */
    public function index(Request $request): JsonResponse
    {
        $appointments = Appointment::query()->with(self::BOOKED_WITH)->bookedBy($this->actor($request)->id)->orderByDesc('scheduled_at')->get();
        $rows = [];
        foreach ($appointments as $appointment) {
            $company = $appointment->getRelationValue('company');
            $rows[] = [...$appointment->toArray(), 'company_name' => $company instanceof Company ? $company->name : null];
        }

        return response()->json(['appointments' => $rows]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $appointment = Appointment::query()->with([...self::BOOKED_WITH, 'thread', 'histories'])->findOrFail($id);
        $this->authorizeFor($this->actor($request), $appointment);

        return response()->json(['appointment' => $appointment]);
    }

    /** A past job called off is one that did not happen: for the pro once its hour has passed, for the customer once its day has. */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $user = $this->actor($request);
        $appointment = Appointment::query()->findOrFail($id);
        $this->authorizeFor($user, $appointment);
        $reason = $this->ownsTheJob($user, $appointment)
            ? ($appointment->isToClose() ? CancellationReason::ProSaysItDidNotHappen : CancellationReason::ProCancelled)
            : ($appointment->isPastDue() ? CancellationReason::CustomerSaysItDidNotHappen : CancellationReason::CustomerCancelled);
        try {
            resolve(CancelAppointmentAction::class)->execute($appointment->id, $user, $reason);
        } catch (AuthorizationException $authorizationException) {
            return response()->json(['error' => $authorizationException->getMessage()], 422);
        }

        return response()->json(['appointment' => $appointment->fresh(self::SHOWN)]);
    }

    /** What the pro charged comes with it, when they give it; a job left open and cancelled can still be closed for a while. */
    public function complete(Request $request, string $id): JsonResponse
    {
        $user = $this->actor($request);
        $appointment = Appointment::query()->findOrFail($id);
        $this->authorizeFor($user, $appointment, proOnly: true);
        Validator::validate($request->all(), ['price' => ['nullable', 'numeric', 'min:0', 'max:1000000']]);
        $price = $request->filled('price') ? $request->float('price') : null;

        $closingLate = $appointment->canStillBeClosed();
        $current = AppointmentStatus::fromStored($appointment->status);
        if (! $closingLate && $current?->canTransitionTo(AppointmentStatus::Completed) !== true) {
            return response()->json(['error' => $current instanceof AppointmentStatus ? "A job that is {$current->label()} can’t be marked done." : 'This job has a status we do not recognize.'], 422);
        }

        if ($closingLate) {
            $appointment->forceFill(['cancellation_reason' => null])->save();
        }

        resolve(CompleteAppointmentAction::class)->execute($appointment->id, $price);

        return response()->json(['appointment' => $appointment->fresh(self::SHOWN)]);
    }

    /** The same checks the web and Homie run; a request still waiting for the pro is confirmed by the time they give. */
    public function reschedule(Request $request, string $id): JsonResponse
    {
        $user = $this->actor($request);
        $appointment = Appointment::query()->findOrFail($id);
        $this->authorizeFor($user, $appointment);
        Validator::validate($request->all(), [
            'scheduled_at' => ['required_without:starts_at', 'date', 'after:now'],
            'starts_at' => ['required_without:scheduled_at', 'date', 'after:now'],
        ]);
        $asPro = $this->ownsTheJob($user, $appointment);
        $confirming = $asPro && $appointment->status === 'pending';
        $when = $request->string($request->filled('scheduled_at') ? 'scheduled_at' : 'starts_at')->toString();

        try {
            resolve(RescheduleAppointmentAction::class)->execute($appointment, Date::parse($when), $asPro);
        } catch (SlotUnavailableException) {
            return response()->json(['error' => 'That time is no longer available.', 'message' => 'Someone is already booked then. Pick another time.'], 409);
        } catch (RescheduleRefusedException $rescheduleRefusedException) {
            return response()->json(['error' => $rescheduleRefusedException->getMessage(), 'message' => $this->refusal($rescheduleRefusedException->getMessage(), $asPro)], 422);
        }

        $this->moveCalendarEvents($appointment);
        $confirming
            ? $this->notices->notifyAccepted($appointment->fresh(['user', 'company.owner', 'listing', 'customer']) ?? $appointment)
            : $this->notices->notifyRescheduled($appointment, except: $user);

        return response()->json(['appointment' => $appointment->fresh(self::SHOWN)]);
    }

    /** Finishing and cancelling keep their own rules from every door; going en route links the pro's app job for live tracking. */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $appointment = Appointment::query()->findOrFail($id);
        $this->authorizeFor($this->actor($request), $appointment, proOnly: true);
        Validator::validate($request->all(), ['status' => ['required', 'string', 'in:on_route,arrived,in_progress,completed,cancelled']]);
        $target = AppointmentStatus::from($request->string('status')->toString());
        if ($target === AppointmentStatus::Completed) {
            return $this->complete($request, $id);
        }

        if ($target === AppointmentStatus::Cancelled) {
            return $this->cancel($request, $id);
        }

        $current = AppointmentStatus::fromStored($appointment->status);
        if ($current?->canTransitionTo($target) !== true) {
            return response()->json(['error' => $current instanceof AppointmentStatus ? "A job that is {$current->label()} can’t be marked {$target->label()}." : 'This job has a status we do not recognize.'], 422);
        }

        try {
            resolve(UpdateAppointmentStatusAction::class)->execute($appointment->id, $target);
        } catch (DomainException $domainException) {
            return response()->json(['error' => $domainException->getMessage()], 422);
        }

        if ($target === AppointmentStatus::OnRoute) {
            resolve(LinkContractorJobAction::class)->execute($appointment->fresh() ?? $appointment);
        }

        return response()->json(['appointment' => $appointment->fresh(self::SHOWN)]);
    }

    /** Five open times with the job's company, after the time it has now. */
    public function availableSlots(Request $request, string $id): JsonResponse
    {
        $appointment = Appointment::query()->findOrFail($id);
        $this->authorizeFor($this->actor($request), $appointment);
        $proposed = resolve(SchedulingService::class)->proposeTimes(count: 5, packageId: $appointment->listing_package_id, durationMOverride: $appointment->time_estimate_minutes, companyId: $appointment->company_id);
        $slots = array_values(array_filter($proposed, static fn (mixed $slot): bool => Date::parse(Typed::stringOrNull(data_get($slot, 'start')))->greaterThan($appointment->scheduled_at ?? Date::now())));

        return response()->json(['slots' => $slots]);
    }

    /** Only the customer rates, never the pro on their own job, once and after it is done. */
    public function rate(Request $request, string $id): JsonResponse
    {
        $user = $this->actor($request);
        $appointment = Appointment::query()->findOrFail($id);
        $this->authorizeFor($user, $appointment);
        Validator::validate($request->all(), ['rating' => ['required', 'integer', 'min:1', 'max:5'], 'review' => ['nullable', 'string', 'max:1000']]);
        $refusal = match (true) {
            $this->ownsTheJob($user, $appointment) => [403, 'Contractor cannot rate this appointment.'],
            (bool) $appointment->rating => [422, 'This appointment has already been rated.'],
            ! $appointment->canBeRated() => [422, 'You can rate it once it’s marked done.'],
            default => null,
        };
        if ($refusal !== null) {
            return response()->json(['error' => $refusal[1]], $refusal[0]);
        }

        resolve(RateAppointmentAction::class)->execute($appointment->id, $request->integer('rating'), $this->given($request, 'review'), $user->id);

        return response()->json(['appointment' => $appointment->fresh()]);
    }

    /** One tap from the feed books a similar service with a verified pro; the time is settled in the chat. */
    public function quickBook(Request $request, QuickBookAppointmentAction $book): JsonResponse
    {
        Validator::validate($request->all(), [
            'contractor_id' => ['required', 'integer', 'exists:users,id'],
            'service_title' => ['required', 'string', 'max:255'],
            'service_description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'service_intent' => ['sometimes', 'nullable', 'string', 'max:64'],
            'details' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
        $pro = User::query()->find($request->integer('contractor_id'));
        $asked = [
            'service_title' => $request->string('service_title')->toString(),
            'service_description' => $this->given($request, 'service_description'),
            'service_intent' => $this->given($request, 'service_intent'),
            'details' => $this->given($request, 'details'),
        ];
        $appointment = $pro instanceof User ? $book->execute($this->actor($request), $pro, $asked) : null;
        if (! $appointment instanceof Appointment) {
            return response()->json(['error' => 'That pro is not taking bookings right now.'], 422);
        }

        return response()->json(['appointment' => $appointment->fresh()], 201);
    }

    /** Said to whoever is moving it: the pro hears about their own hours, the customer to pick another time. */
    private function refusal(string $reason, bool $asPro): string
    {
        return match (true) {
            $reason !== 'Outside working hours.' => $reason,
            $asPro => 'That’s outside your working hours. Change your hours or pick another time.',
            default => 'The pro doesn’t work then. Pick another time.',
        };
    }

    /** The customer's and the pro's Google Calendar events follow the job; a calendar that fails is logged, never fatal. */
    private function moveCalendarEvents(Appointment $appointment): void
    {
        $owner = $appointment->company_id === null ? null : Company::query()->whereKey($appointment->company_id)->value('owner_id');
        $events = [
            'client' => [$appointment->client_google_event_id, $appointment->user_id],
            'contractor' => [$appointment->google_event_id, $owner],
        ];
        foreach ($events as $side => [$eventId, $userId]) {
            $person = $this->calendarOwner($eventId, $userId);
            if (! $person instanceof User || ! is_string($eventId)) {
                continue;
            }

            try {
                resolve(GoogleCalendarService::class)->updateEvent($person, $eventId, $appointment);
            } catch (Exception $exception) {
                Log::warning("[AppointmentController] Failed to update {$side} calendar event", ['error' => $exception->getMessage(), 'appointment_id' => $appointment->id]);
            }
        }
    }

    /** Whose calendar holds the event, when the job has one there. */
    private function calendarOwner(mixed $eventId, mixed $userId): ?User
    {
        return is_string($eventId) && $eventId !== '' && is_int($userId) ? User::query()->find($userId) : null;
    }

    private function given(Request $request, string $field): ?string
    {
        return $request->filled($field) ? $request->string($field)->toString() : null;
    }

    /** The job's customer or its pro, or only its pro. */
    private function authorizeFor(User $user, Appointment $appointment, bool $proOnly = false): void
    {
        abort_unless($this->ownsTheJob($user, $appointment) || (! $proOnly && $user->id === $appointment->user_id), 403, 'Not authorized');
    }

    private function ownsTheJob(User $user, Appointment $appointment): bool
    {
        return $appointment->company_id !== null && Company::query()->whereKey($appointment->company_id)->where('owner_id', $user->id)->exists();
    }
}
