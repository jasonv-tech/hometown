<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Http\Controllers\Api\Sync\Concerns\ServesAnOfflineList;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\AppJobResource;
use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Services\App\AppointmentForOwnJob;
use App\Services\AvailabilityService;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * Sync endpoints for the mobile app's offline job list. Same contract as
 * {@see AppCustomerController}: delta pull via `?since`, last-write-wins push.
 */
class AppJobController extends Controller
{
    use ServesAnOfflineList;

    public function index(Request $request): JsonResponse
    {
        return $this->changesSince($request, AppJob::withTrashed()->with('photos'), AppJobResource::collection(...));
    }

    public function store(Request $request): JsonResponse
    {
        return $this->withIdempotency($request, 'job.create', function () use ($request): JsonResponse {
            $data = $this->validateData($request);
            $data['app_customer_id'] = $this->resolveCustomerId($request, $data);
            // Wire-only: the device addresses customers by client_id, the column is app_customer_id. Leaving it in the
            // array hands a non-fillable key to mass assignment, silently discarded in production, a 500 everywhere
            // else, so every job the app made with a customer on it failed to sync locally.
            unset($data['customer_client_id']);

            $job = AppJob::query()->firstOrNew([
                'user_id' => $this->actor($request)->id,
                'client_id' => $data['client_id'] ?? null,
            ]);
            $job->fill($data + ['user_id' => $this->actor($request)->id])->save();

            // A job the contractor booked themselves gets a real appointment, which is what makes it referable. Without it
            // Force Booking leaves this null, and the one action taken to hand a job to another pro would prevent it.
            resolve(AppointmentForOwnJob::class)->ensureFor($job, $this->actor($request));

            return response()->json(['data' => new AppJobResource($job->fresh())], 201);
        });
    }

    /**
     * Update by the device's stable client_id. It binds on client_id (not the
     * server id) so the offline client never needs to learn the server id
     * before it can edit a row it created offline.
     */
    public function update(Request $request, string $clientId): JsonResponse
    {
        $job = AppJob::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();

        $data = $this->validateData($request);
        $data['app_customer_id'] = $this->resolveCustomerId($request, $data);
        unset($data['customer_client_id']);

        // Unknown locally? Treat as an upsert so an out-of-order edit still lands.
        if (($job === null)) {
            $job = new AppJob;
            $job->fill($data + [
                'user_id' => $this->actor($request)->id,
                'client_id' => $clientId,
            ])->save();

            resolve(AppointmentForOwnJob::class)->ensureFor($job, $this->actor($request));

            return response()->json(['data' => new AppJobResource($job->fresh())], 201);
        }

        if ($job->updated_at_ms > ($data['updated_at_ms'] ?? 0)) {
            return response()->json(['data' => new AppJobResource($job)], 409);
        }

        // A booked job's time is the appointment's, and this endpoint does not
        // get to change it.
        $data = $this->keepJobOnItsAppointment($job, $data);

        $job->fill($data)->save();

        // How long it takes, though, is the contractor's to say.
        $this->carryDurationToTheAppointment($job, $data);

        // A lead that becomes a real booking earns its appointment now.
        resolve(AppointmentForOwnJob::class)->ensureFor($job->refresh(), $this->actor($request));

        // fresh(): the appointment id was just written to the row, and the
        // client decides whether to draw "Refer this job" from it.
        return response()->json(['data' => new AppJobResource($job->fresh())]);
    }

    public function destroy(Request $request, string $clientId): JsonResponse
    {
        $job = AppJob::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();

        if ($job !== null) {
            $sentAt = $request->integer('updated_at_ms');
            $job->update(['updated_at_ms' => $sentAt !== 0 ? $sentAt : Date::now()->valueOf()]);
            $job->delete();
        }

        return response()->json(['data' => ['client_id' => $clientId, 'deleted' => true]]);
    }

    /**
     * Push the job's duration onto its appointment. The opposite direction of scheduled_at, and deliberately so. WHEN a
     * job happens is a negotiation between two people and the appointment owns it. More in
     * docs/internal/audit/AppJobController.md.
     *
     * @param  array<string, mixed>  $data
     */
    private function carryDurationToTheAppointment(AppJob $job, array $data): void
    {
        // Absent is not zero and not sixty. The app sends this payload for a
        // renamed title or a ticked task, and an edit that says nothing about
        // time must not shrink a six-hour booking back to the default.
        if (! array_key_exists('duration_minutes', $data) || $data['duration_minutes'] === null) {
            return;
        }

        $appointment = $job->appointment;
        if (($appointment === null) || $appointment->status === 'cancelled') {
            return;
        }

        // time_estimate_minutes is a smallint: 32767 is the ceiling, and a
        // value over it would be silently truncated to something shorter than
        // what was asked for, which is the dangerous direction.
        $minutes = max(15, min(32767, Typed::int($data['duration_minutes'])));

        if ($appointment->time_estimate_minutes === $minutes) {
            return;
        }

        $wasAt = $appointment->scheduled_at?->copy();
        $appointment->forceFill(['time_estimate_minutes' => $minutes])->save();

        // And the hour it holds on the calendar grows with it, or the conflict
        // check reads the new length while the reservation still says the old.
        if ($wasAt !== null) {
            $row = resolve(AvailabilityService::class)
                ->availabilityRowFor($appointment->company_id, $wasAt, lock: false);

            $row?->releaseBusySlot($wasAt->toIso8601String(), $appointment->id);
            $row?->refresh();
            $row?->markAsBusy($wasAt->toIso8601String(), $minutes, $appointment->id);
        }
    }

    /**
     * A booked job's time belongs to its appointment, not to this endpoint. The app puts scheduled_at in every
     * job.update body and enqueues one for any change at all, a title, a note, a ticked punch-list task. More in
     * docs/internal/audit/AppJobController.md.
     *
     * @param  array<string, mixed>  $data  the job.update body
     * @return array<string, mixed> the body, with the appointment's time in place of the app's
     */
    private function keepJobOnItsAppointment(AppJob $job, array $data): array
    {
        if ($job->appointment_id === null || ! array_key_exists('scheduled_at', $data)) {
            return $data;
        }

        $appointment = $job->appointment;

        // Status is deliberately not consulted. More in docs/internal/audit/AppJobController.md.
        if (($appointment === null) || $appointment->status === 'cancelled') {
            return $data;
        }

        $authoritative = $appointment->scheduled_at;
        if (($authoritative === null)) {
            return $data;
        }

        $sent = is_string($data['scheduled_at']) && $data['scheduled_at'] !== '' ? Date::parse($data['scheduled_at']) : null;
        if ($sent instanceof Carbon && $authoritative->equalTo($sent)) {
            return $data;
        }

        $data['scheduled_at'] = $authoritative;
        $data['updated_at_ms'] = max(
            Typed::int($data['updated_at_ms'] ?? 0) + 1,
            Date::now()->valueOf(),
        );

        return $data;
    }

    /** @return array<string, mixed> the job's fields the app may write */
    private function validateData(Request $request): array
    {
        return $this->validInput($request, [
            'client_id' => ['nullable', 'uuid'],
            'customer_client_id' => ['nullable', 'uuid'],
            // `pending` is a lead the assistant hasn't put a time on yet. It was missing here, so pricing one on the
            // phone 422'd and the job never left the device, prod held zero pending rows.
            'status' => ['required', 'in:pending,estimated,scheduled,inProgress,completed,cancelled'],
            'service_title' => ['required', 'string', 'max:190'],
            'service_description' => ['nullable', 'string'],
            'service_intent' => ['nullable', 'string', 'max:120'],
            'price_min' => ['nullable', 'numeric'],
            'price_max' => ['nullable', 'numeric'],
            'labor_total' => ['nullable', 'numeric'],
            'materials_total' => ['nullable', 'numeric'],
            'materials_markup_pct' => ['nullable', 'numeric'],
            'duration_minutes' => ['nullable', 'integer'],
            'scheduled_at' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
            // The job's punch list, a flat array of check-off tasks. `title` is the only required field; the device
            // owns the stable `id` (uuid) and `done`, and `photo` may be a local path mid-upload that the app
            // reconciles to a hosted URL on pull, so it's a permissive string here, not a URL.
            'tasks' => ['nullable', 'array'],
            'tasks.*.id' => ['nullable', 'string', 'max:64'],
            'tasks.*.title' => ['required', 'string', 'max:500'],
            'tasks.*.done' => ['nullable', 'boolean'],
            'tasks.*.section' => ['nullable', 'string', 'max:120'],
            'tasks.*.photo' => ['nullable', 'string', 'max:2048'],
            'completed_at' => ['nullable', 'date'],
            'updated_at_ms' => ['required', 'integer'],
        ]);
    }

    /**
     * Map the device's local customer reference (a client_id uuid) to the
     * server-side app_customer_id, if the customer has already synced.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveCustomerId(Request $request, array $data): ?int
    {
        $clientId = Typed::filled($data['customer_client_id'] ?? null);
        $id = $clientId !== null ? Typed::int(AppCustomer::query()->where('user_id', $this->actor($request)->id)->where('client_id', $clientId)->value('id')) : 0;

        return $id !== 0 ? $id : null;
    }
}
