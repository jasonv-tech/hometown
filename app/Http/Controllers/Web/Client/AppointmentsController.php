<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Actions\Appointments\RateAppointmentAction;
use App\Actions\Chat\MarkConversationReadAction;
use App\Actions\Chat\OpenAppointmentThreadAction;
use App\Enums\CancellationReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StreetAddressRequest;
use App\Http\Support\CustomerAppointmentCard;
use App\Models\Appointment;
use App\Models\ChatAttachment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Notification;
use App\Models\Review;
use App\Services\ChatImageService;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

final class AppointmentsController extends Controller
{
    public function __construct(
        private readonly CancelAppointmentAction $cancel,
        private readonly RateAppointmentAction $rate,
    ) {}

    public function index(Request $request): Factory|View
    {
        $userId = $this->actor($request)->id;
        $card = CustomerAppointmentCard::of(...);
        $active = $this->mine($userId)->ahead()->soonestFirst()->get()->map($card);
        // Its day has passed and the pro has not closed it: not upcoming, not done.
        $pastDue = $this->mine($userId)->pastDue()->orderByDesc('scheduled_at')->get()->map($card);
        $completed = $this->mine($userId)->where('status', 'completed')->latest('updated_at')->get()->map($card);
        // A booking the team declined ended too: it is listed with the cancelled ones.
        $cancelled = $this->mine($userId)->whereIn('status', ['cancelled', 'declined'])->latest('updated_at')->get()->map($card);

        $stats = [
            'active' => $active->count(),
            'past_due' => $pastDue->count(),
            'completed' => $completed->count(),
            'cancelled' => $cancelled->count(),
            'total' => Appointment::bookedBy($userId)->count(),
            'unreviewed' => Appointment::bookedBy($userId)->awaitingARating()->count(),
        ];

        return view('web.portal.client.v2.appointments', ['active' => $active, 'pastDue' => $pastDue, 'completed' => $completed, 'cancelled' => $cancelled, 'stats' => $stats]);
    }

    public function show(Request $request, string $id): Factory|View
    {
        $user = $this->actor($request);
        $appointment = Appointment::query()->bookedBy($user->id)->whereKey((int) $id)
            // A business that closed its account still names the job it had.
            ->with(['company' => static function (Relation $company): void {
                $company->getQuery()->withoutGlobalScope(SoftDeletingScope::class)->select(['id', 'name', 'logo_url', 'primary_specialty']);
            }, 'listing:id,title', 'user.defaultAddress'])
            ->firstOrFail();

        $thread = resolve(OpenAppointmentThreadAction::class)->execute($appointment);
        // The page shows the conversation, so it is read.
        resolve(MarkConversationReadAction::class)->execute($thread, $user);

        // What people wrote; the system's own notes and private words with Homie stay out of the customer's view.
        $messages = $thread->messages()->customerVisible()->where('role', '!=', 'system')->with('attachments')->orderBy('created_at')->get()
            ->map(static fn (ChatMessage $m): array => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'content' => $m->content,
                'created_at' => $m->created_at?->toIso8601String(),
                'attachments' => $m->attachments->map(static fn (ChatAttachment $a): array => ['id' => $a->id, 'url' => $a->url, 'thumbnail_url' => $a->thumbnail_url])->values(),
            ]);

        return view('web.portal.client.v2.appointment-detail', [
            'appointment' => $this->forTheCustomer($appointment, $thread, $user->id),
            'messages' => $messages,
        ]);
    }

    public function sendMessage(Request $request, string $id, ChatImageService $images): JsonResponse
    {
        $hasImages = $request->hasFile('images');
        Validator::validate($request->all(), [
            'message' => $hasImages ? 'nullable|string' : 'required|string',
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpeg,png,gif,webp', 'max:10240'],
        ]);

        $user = $this->actor($request);
        $appointment = Appointment::query()->bookedBy($user->id)->whereKey((int) $id)->firstOrFail();

        $thread = resolve(OpenAppointmentThreadAction::class)->execute($appointment);

        $content = $request->string('message', '')->toString();
        if ($content === '' && $hasImages) {
            $content = '[Image]';
        }

        $message = ChatMessage::create([
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'role' => 'user',
            'content' => $content,
            'metadata' => ['has_attachments' => $hasImages],
        ]);

        $files = $request->file('images');
        if ($hasImages && is_array($files)) {
            $images->processImages($message, array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile)), $user);
        }

        resolve(MarkConversationReadAction::class)->execute($thread, $user);

        $message->load('attachments');

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'content' => $message->content,
                'user_id' => $message->user_id,
                'created_at' => $message->created_at?->toIso8601String(),
                'attachments' => $message->attachments,
            ],
        ]);
    }

    /** The street of a booking that has none, while the visit is ahead. The pro hears it at once. */
    public function giveAddress(StreetAddressRequest $request, string $id): JsonResponse
    {
        $appointment = Appointment::query()->bookedBy($this->actor($request)->id)->whereKey((int) $id)->firstOrFail();
        abort_unless($appointment->lacksAStreet() && in_array($appointment->status, Appointment::BOOKED, true) && ! $appointment->isPastDue(), 422, 'This appointment doesn’t need an address now.');

        $appointment->giveStreetAddress($request->string('address')->toString());

        $owner = $appointment->company?->owner_id;
        if ($owner !== null) {
            Notification::create([
                'receiver_id' => $owner,
                'notifiable_type' => Appointment::class,
                'notifiable_id' => $appointment->id,
                'type' => 'appointment',
                'message' => ($appointment->customerLabel() ?? 'Your customer').' added the street address for '
                    .($appointment->display_service_title ?? 'their job').': '.$appointment->service_address.'.',
                'is_read' => false,
            ]);
        }

        return response()->json(['success' => true, 'service_address' => $appointment->service_address]);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $user = $this->actor($request);
        $appointment = Appointment::query()->bookedBy($user->id)->whereKey((int) $id)->firstOrFail();

        // The pro hears which it was: a cancellation, or a visit whose day passed without it happening.
        $reason = $appointment->isPastDue() ? CancellationReason::CustomerSaysItDidNotHappen : CancellationReason::CustomerCancelled;

        $this->cancel->execute($appointment->id, $user, $reason);

        return response()->json(['success' => true, 'status' => $appointment->refresh()->status]);
    }

    public function rate(Request $request, string $id): JsonResponse
    {
        Validator::validate($request->all(), [
            'stars' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $userId = $this->actor($request)->id;
        $appointment = Appointment::query()->bookedBy($userId)->whereKey((int) $id)->firstOrFail();

        abort_if($appointment->rating !== null, 422, 'This appointment has already been rated.');
        abort_unless($appointment->canBeRated(), 422, 'You can rate it once it’s marked done.');

        $stars = $request->integer('stars');
        $comment = $request->string('comment', '')->toString();

        $alreadyReviewed = $this->reviewedBefore($appointment, $userId);

        $this->rate->execute($appointment->id, $stars, $comment, $userId);

        return response()->json(['success' => true, 'public_review' => $alreadyReviewed ? 'kept' : 'posted']);
    }

    /** @return Builder<Appointment> the customer's own bookings with the business and listing they show */
    private function mine(int $userId): Builder
    {
        return Appointment::query()->bookedBy($userId)->with(['company:id,name,logo_url', 'listing:id,title']);
    }

    /**
     * The appointment as the customer's page reads it: only these fields, never
     * the pro's company row with its money columns and tax id.
     *
     * @return array<string, mixed>
     */
    private function forTheCustomer(Appointment $appointment, ChatThread $thread, int $userId): array
    {
        $noStreet = $appointment->lacksAStreet();
        $address = $appointment->user?->defaultAddress;

        return [
            'id' => $appointment->id,
            'status' => $appointment->status,
            'service_title' => $appointment->display_service_title,
            'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
            // Its day has passed where the job is and nobody closed it: the same rule the cancel endpoint reads.
            'past_due' => $appointment->isPastDue(),
            'can_rate' => $appointment->canBeRated(),
            // Said before they write: a second job with the same pro keeps its rating off the public page.
            'rating_goes_public' => $appointment->canBeRated() ? ! $this->reviewedBefore($appointment, $userId) : null,
            'service_address' => $noStreet ? null : $appointment->service_address,
            // No street: the page names the area, and never passes a ZIP off as an address.
            'service_area' => $noStreet ? $appointment->area() : null,
            // Asked for while the visit is ahead: after it, or once it is off, there is nowhere to send it.
            'ask_for_street' => $noStreet && in_array($appointment->status, Appointment::BOOKED, true) && ! $appointment->isPastDue(),
            // Who called it off, as the email and the notice say it.
            'cancelled_note' => $appointment->status === 'cancelled' ? str_replace("'", '’', $appointment->cancelledForTheCustomer()) : null,
            'cancelled_next' => $appointment->status === 'cancelled' ? $appointment->nextStepForTheCustomer() : null,
            'cancelled_action' => $appointment->status === 'cancelled' ? $appointment->nextStepLabelForTheCustomer() : null,
            // Taken off the calendar because it didn't happen: the badge says so, not "Cancelled".
            'did_not_happen' => $appointment->didNotHappen(),
            'rated_at' => $appointment->rated_at?->toIso8601String(),
            'rating' => $appointment->rating,
            'review' => $appointment->review,
            'price' => $appointment->price,
            'price_min' => $appointment->price_min,
            'price_max' => $appointment->price_max,
            'price_range' => $appointment->price_range,
            'company' => $appointment->company !== null ? [
                ...$appointment->company->only(['id', 'name', 'logo_url', 'primary_specialty']),
                // The business line, or the owner's number when the business has none (Company::phoneForItsCustomers).
                'phone' => $appointment->company->phoneForItsCustomers(),
            ] : null,
            'listing' => $appointment->listing?->only(['id', 'title']),
            'thread' => ['id' => $thread->id],
            'user' => ['defaultAddress' => $address?->only(['line1', 'city', 'state', 'zipcode'])],
        ];
    }

    /**
     * One public review per customer and business: a second job's rating is kept
     * on the job, and the first review stays the one others read.
     */
    private function reviewedBefore(Appointment $appointment, int $userId): bool
    {
        return $appointment->company_id !== null
            && Review::query()->ofCompany($appointment->company_id)->where('user_id', $userId)->exists();
    }
}
