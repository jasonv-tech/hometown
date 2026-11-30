<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Actions\Appointments\CompleteAppointmentAction;
use App\Actions\Appointments\RescheduleAppointmentAction;
use App\Actions\Appointments\UpdateAppointmentStatusAction;
use App\Enums\AppointmentStatus;
use App\Enums\CancellationReason;
use App\Exceptions\Domain\DomainException;
use App\Exceptions\RescheduleRefusedException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StreetAddressRequest;
use App\Http\Resources\Portal\ProJobResource;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;

/** The pro's Jobs page and each job's page: the list, the detail, and every change the pro makes to a job there. */
final class ContractorProjectsController extends Controller
{
    private const array LOADED = ['user', 'listing', 'company', 'customer'];

    public function __construct(private readonly AppointmentNotifier $notices) {}

    /** Every job, what needs the pro first: to close (today's first), under way, coming up soonest; done and called off last, newest first. */
    public function index(Request $request): JsonResponse|View|RedirectResponse
    {
        $company = $this->companyOf($request);
        if (! $company instanceof Company) {
            return redirect('/portal/contractor')->with('error', 'Please complete your company profile first');
        }

        $today = today(Timezone::BUSINESS);
        $jobs = Appointment::query()->where('company_id', $company->id)->withWhoItIsFor()->get()
            ->sort(fn (Appointment $a, Appointment $b): int => $this->order($a, $today) <=> $this->order($b, $today))->values();
        // Who hears about each job, in a few queries for the whole list.
        $reach = $this->notices->reach($jobs);
        $projects = $jobs->map(static fn (Appointment $job): array => ProJobResource::of($job, $reach[$job->id] ?? null));

        return $request->wantsJson() ? response()->json(['projects' => $projects]) : view('web.portal.contractor.projects', ['projects' => $projects]);
    }

    /** One job, with what the pro needs to run it: the customer, the steps so far, the conversation and the invoices. */
    public function show(Request $request, string $id): View
    {
        $user = $this->actor($request);
        $job = $this->jobOf($request, $id, ['user', 'listing:id,title', 'company:id,owner_id', 'customer']);
        // The conversation about the job: in the portal, or the texts it was booked in.
        $thread = ChatThread::query()->where('appointment_id', $job->id)
            ->where(static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->where('is_ai_chat', false)->orWhere('origin_type', 'sms'))->latest('id')->first();
        $project = [
            ...ProJobResource::of($job),
            // Where a job with no street is, as the customer's page names it.
            'area' => $job->lacksAStreet() ? $job->area() : null,
            'rating' => $job->rating,
            'review' => $job->review,
            // Invoices are made out to an account; a job booked by text has none yet.
            'invoice_client_id' => $job->isFiledUnderThePro() ? null : $job->user_id,
            'thread_id' => $thread instanceof ChatThread ? $thread->id : null,
            'histories' => ProJobResource::history($job),
        ];

        return view('web.portal.contractor.project-detail', ['project' => $project, 'messages' => $this->lastWords($thread, $user), 'invoices' => $this->invoicesOf($job)]);
    }

    /** The checks the app makes: the pro's hours and nobody else in that hour; a request still waiting is confirmed by the time given. */
    public function reschedule(Request $request, string $id): JsonResponse
    {
        Validator::validate($request->all(), ['scheduled_at' => ['required', 'date_format:Y-m-d\\TH:i']]);
        $job = $this->jobOf($request, $id);
        $newDate = Date::createFromFormat('Y-m-d\\TH:i', $request->string('scheduled_at')->toString(), Timezone::BUSINESS)?->utc();
        if ($newDate === null || $newDate->isPast()) {
            return response()->json(['message' => 'Pick a time that hasn’t passed.'], 422);
        }

        $confirming = $job->status === 'pending';
        try {
            resolve(RescheduleAppointmentAction::class)->execute($job, $newDate, true);
        } catch (SlotUnavailableException) {
            return response()->json(['message' => 'Another job is already booked then. Pick another time.'], 409);
        } catch (RescheduleRefusedException $rescheduleRefusedException) {
            return response()->json(['message' => match ($rescheduleRefusedException->getMessage()) {
                'Outside working hours.' => 'That’s outside your working hours. Change your hours or pick another time.',
                'Cannot reschedule at this stage.' => 'Only a job that hasn’t started can be moved.',
                default => $rescheduleRefusedException->getMessage(),
            }], 422);
        }

        $notices = resolve(AppointmentNotifier::class);
        $moved = $job->fresh(['user', 'company.owner', 'listing', 'customer']) ?? $job;
        $confirming ? $notices->notifyAccepted($moved) : $notices->notifyRescheduled($moved, except: $this->actor($request));

        return $this->answer($job);
    }

    /** Through the actions the app and the panel use; a job left open and cancelled can still be closed for a while. */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        Validator::validate($request->all(), ['status' => ['required', 'in:on_route,arrived,in_progress,completed,cancelled'], 'price' => ['nullable', 'numeric', 'min:0', 'max:1000000']]);
        $user = $this->actor($request);
        $job = $this->jobOf($request, $id);
        $target = AppointmentStatus::from($request->string('status')->toString());
        $current = AppointmentStatus::fromStored($job->status);
        $closingLate = $target === AppointmentStatus::Completed && $job->canStillBeClosed();
        abort_unless($closingLate || $current?->canTransitionTo($target) === true, 422, $current instanceof AppointmentStatus
            ? "A job that is {$current->label()} can't be marked {$target->label()}."
            : 'This job has a status we do not recognize.');
        if ($closingLate) {
            $job->forceFill(['cancellation_reason' => null])->save();
        }

        try {
            $this->apply($job, $target, $user, $request->filled('price') ? $request->float('price') : null);
        } catch (DomainException $domainException) {
            return response()->json(['success' => false, 'message' => $domainException->getMessage()], 422);
        }

        return $this->answer($job);
    }

    /** The street of a job that has none, when the customer gave it to the pro some other way. */
    public function giveAddress(StreetAddressRequest $request, string $id): JsonResponse
    {
        $job = $this->jobOf($request, $id);
        abort_unless($job->lacksAStreet() && ! in_array($job->status, ['completed', 'cancelled', 'declined'], true), 422, 'This job doesn’t need an address now.');
        $job->giveStreetAddress($request->string('address')->toString());

        return $this->answer($job);
    }

    /** What the pro charged for a finished job: one marked done with only an estimate counts nothing until it has its price. */
    public function setPrice(Request $request, string $id): JsonResponse
    {
        Validator::validate($request->all(), ['price' => ['required', 'numeric', 'min:0', 'max:1000000']]);
        $job = $this->jobOf($request, $id);
        abort_unless($job->status === AppointmentStatus::Completed->value, 422, 'You can add the price once the job is done.');
        $job->setFinalPrice($request->float('price'));

        return $this->answer($job);
    }

    /** The pro confirms a scheduled job: its status stays, and it cannot be handed to another pro any more. */
    public function accept(Request $request, string $id): JsonResponse
    {
        $job = $this->jobOf($request, $id);
        if ($job->accepted_at === null && $job->status === 'scheduled') {
            $job->update(['accepted_at' => now()]);
            // The customer was told the pro would confirm; this is the confirmation.
            resolve(AppointmentNotifier::class)->notifyAccepted($job->fresh(['user', 'company.owner', 'listing', 'customer']) ?? $job);
        }

        return response()->json(['success' => true, 'accepted_at' => $job->accepted_at?->toIso8601String()]);
    }

    private function apply(Appointment $job, AppointmentStatus $target, User $user, ?float $price): void
    {
        match ($target) {
            AppointmentStatus::Completed => resolve(CompleteAppointmentAction::class)->execute($job->id, $price),
            // A past job called off is one the pro says never happened, and the customer is told so.
            AppointmentStatus::Cancelled => resolve(CancelAppointmentAction::class)->execute($job->id, $user, $job->isToClose() ? CancellationReason::ProSaysItDidNotHappen : CancellationReason::ProCancelled),
            default => resolve(UpdateAppointmentStatusAction::class)->execute($job->id, $target),
        };
    }

    /** @return array{0: int, 1: int, 2: int} the job's group, then today's before older ones, then the time within the group */
    private function order(Appointment $job, CarbonInterface $today): array
    {
        $at = $job->scheduled_at?->getTimestamp();

        return match (true) {
            $job->isToClose() => [0, $job->scheduled_at?->gte($today) === true ? 0 : 1, $at ?? 0],
            in_array($job->status, Appointment::UNDER_WAY, true) => [1, 0, $at ?? PHP_INT_MAX],
            in_array($job->status, Appointment::BOOKED, true) => [2, 0, $at ?? PHP_INT_MAX],
            default => [3, 0, -($at ?? 0)],
        };
    }

    /** @return list<array{id: int, text: string, mine: bool, at: string|null}> the last few things people said, on the side the inbox shows them */
    private function lastWords(?ChatThread $thread, User $pro): array
    {
        $said = $thread instanceof ChatThread ? ChatMessage::query()->where('thread_id', $thread->id)->customerVisible()->where('role', '!=', 'system')->latest('id')->limit(5)->get()->reverse() : [];
        $words = [];
        foreach ($said as $message) {
            $words[] = ['id' => $message->id, 'text' => is_string($message->content) ? $message->content : '', 'mine' => $message->isFromTheBusiness($pro->id), 'at' => $message->created_at?->toIso8601String()];
        }

        return $words;
    }

    /** @return list<array<string, mixed>> every invoice on the job, newest first: a deposit, labor, materials or a change order */
    private function invoicesOf(Appointment $job): array
    {
        $invoices = [];
        foreach (Invoice::query()->where('appointment_id', $job->id)->where('company_id', $job->company_id)->latest()->get() as $invoice) {
            $invoices[] = [
                'id' => $invoice->id, 'number' => $invoice->number, 'status' => $invoice->status,
                'total' => is_numeric($invoice->total) ? (float) $invoice->total : 0.0, 'currency' => $invoice->currency,
                'issued_at' => $invoice->issued_at?->toIso8601String(), 'due_at' => $invoice->due_at?->toIso8601String(), 'paid_at' => $invoice->paid_at?->toIso8601String(),
            ];
        }

        return $invoices;
    }

    private function answer(Appointment $job): JsonResponse
    {
        return response()->json(['success' => true, 'appointment' => ProJobResource::withHistory($job->fresh(self::LOADED) ?? $job)]);
    }

    /** @param list<string> $with */
    private function jobOf(Request $request, string $id, array $with = []): Appointment
    {
        $company = $this->companyOf($request);
        abort_unless($company instanceof Company, 403);

        return Appointment::query()->where('company_id', $company->id)->whereKey($id)->with($with)->firstOrFail();
    }

    private function companyOf(Request $request): ?Company
    {
        return Company::query()->where('owner_id', $this->actor($request)->id)->first();
    }
}
