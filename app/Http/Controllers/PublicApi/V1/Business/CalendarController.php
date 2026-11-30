<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Enums\CancellationReason;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\Appointment;
use App\Models\ProviderAvailability;
use App\Services\AvailabilityService;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The company's calendar through the Business API: the weekly hours and what is booked or blocked, the
 * appointments, and block-offs. A new appointment must fit a free slot of the company's hours.
 */
final class CalendarController
{
    use ServesTheBusiness;

    public function availability(Request $request): JsonResponse
    {
        Validator::validate($request->all(), ['from' => ['sometimes', 'date'], 'to' => ['sometimes', 'date', 'after:from']]);
        $row = ProviderAvailability::ensureGlobal($this->subject()->companyId);
        $from = $request->filled('from') ? $this->parseAt($request->string('from')->toString()) : now();
        $to = $request->filled('to') ? $this->parseAt($request->string('to')->toString()) : Date::instance($from)->addDays(14);
        $busy = array_values(array_filter($row->busySlots(), static fn (array $slot): bool => is_string($slot['start'] ?? null) && $slot['start'] >= Date::instance($from)->toIso8601String() && $slot['start'] <= Date::instance($to)->toIso8601String()));

        return new JsonResponse([
            'object' => 'availability', 'timezone' => $this->company()->tz(),
            'weekly' => ['days' => $row->work_days ?? [1, 2, 3, 4, 5], 'windows' => $row->slots ?? []],
            'busy' => array_map(fn (array $slot): array => [
                'start' => $this->at(Date::parse(Typed::string($slot['start']))), 'end' => isset($slot['end']) ? $this->at(Date::parse(Typed::string($slot['end']))) : null,
                'kind' => ($slot['reason'] ?? null) === 'appointment' ? 'appointment' : 'block_off', 'id' => ($slot['reason'] ?? null) === 'appointment' ? null : ($slot['id'] ?? null),
            ], $busy),
        ]);
    }

    public function updateAvailability(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'days' => ['required', 'array', 'min:1'], 'days.*' => ['integer', 'between:1,7'],
            'windows' => ['required', 'array', 'min:1', 'max:4'], 'windows.*.start' => ['required', 'date_format:H:i'], 'windows.*.end' => ['required', 'date_format:H:i', 'after:windows.*.start'],
        ]);
        ProviderAvailability::ensureGlobal($this->subject()->companyId)->forceFill(['work_days' => Typed::list($data['days'] ?? null), 'slots' => Typed::list($data['windows'] ?? null), 'is_active' => true])->save();

        return $this->availability($request);
    }

    public function appointments(Request $request): JsonResponse
    {
        return $this->page($request, $this->mine(), $this->present(...));
    }

    public function showAppointment(string $id): JsonResponse
    {
        return new JsonResponse($this->present($this->one($this->mine(), $id, 'appointment')));
    }

    public function storeAppointment(Request $request, AvailabilityService $availability): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'scheduled_at' => ['required', 'date'], 'duration_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'details' => ['nullable', 'string', 'max:5000'], 'contact_phone' => ['nullable', 'string', 'max:32'],
            'price_min_cents' => ['nullable', 'integer', 'min:0'], 'price_max_cents' => ['nullable', 'integer', 'gte:price_min_cents'],
        ]);
        $start = Date::instance($this->parseAt(Typed::string($data['scheduled_at'] ?? null)));
        $end = $start->copy()->addMinutes(Typed::int($data['duration_minutes'] ?? null));
        if ($availability->hasConflict($this->subject()->companyId, $start, $end)) {
            throw Problem::make('slot_unavailable', 'This time is outside the working hours or overlaps another booking.', 'scheduled_at');
        }

        $appointment = DB::transaction(function () use ($data, $start): Appointment {
            $appointment = Appointment::query()->create([
                'company_id' => $this->subject()->companyId, 'user_id' => $this->subject()->userId, 'status' => 'scheduled',
                'scheduled_at' => $start, 'time_estimate_minutes' => Typed::int($data['duration_minutes'] ?? null), 'details' => $data['details'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null, 'ordered_at' => now(),
                'price_min' => isset($data['price_min_cents']) ? Typed::int($data['price_min_cents']) / 100 : null,
                'price_max' => isset($data['price_max_cents']) ? Typed::int($data['price_max_cents']) / 100 : null,
            ]);
            ProviderAvailability::ensureGlobal($this->subject()->companyId)->markAsBusy($start->toIso8601String(), Typed::int($data['duration_minutes'] ?? null), $appointment->id);

            return $appointment;
        });

        return new JsonResponse($this->present($appointment), 201);
    }

    public function updateAppointment(Request $request, string $id): JsonResponse
    {
        $appointment = $this->one($this->mine(), $id, 'appointment');
        $data = ValidInput::of($request->all(), ['details' => ['sometimes', 'nullable', 'string', 'max:5000'], 'contact_phone' => ['sometimes', 'nullable', 'string', 'max:32']]);
        $appointment->forceFill($data)->save();

        return new JsonResponse($this->present($appointment));
    }

    public function cancelAppointment(Request $request, string $id, CancelAppointmentAction $cancel): Response
    {
        Validator::validate($request->all(), ['reason' => ['sometimes', 'string', 'max:255']]);
        $appointment = $this->one($this->mine(), $id, 'appointment');
        $cancel->execute($appointment->id, $this->pro(), CancellationReason::ProCancelled);

        return response()->noContent();
    }

    public function blockOffs(): JsonResponse
    {
        $blocks = array_values(array_filter(ProviderAvailability::ensureGlobal($this->subject()->companyId)->busySlots(), static fn (array $slot): bool => ($slot['reason'] ?? null) !== 'appointment'));

        return new JsonResponse(['object' => 'list', 'data' => array_map(fn (array $slot): array => [
            'id' => $slot['id'] ?? null, 'object' => 'block_off', 'reason' => $slot['reason'] ?? 'blocked',
            'start' => isset($slot['start']) ? $this->at(Date::parse(Typed::string($slot['start']))) : null,
            'end' => isset($slot['end']) ? $this->at(Date::parse(Typed::string($slot['end']))) : null,
        ], $blocks), 'has_more' => false]);
    }

    public function storeBlockOff(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), ['start' => ['required', 'date'], 'end' => ['required', 'date', 'after:start'], 'reason' => ['nullable', 'string', 'max:120']]);
        $row = ProviderAvailability::ensureGlobal($this->subject()->companyId);
        $block = ['id' => 'blk_'.Str::ulid(), 'start' => Date::instance($this->parseAt(Typed::string($data['start'] ?? null)))->toIso8601String(), 'end' => Date::instance($this->parseAt(Typed::string($data['end'] ?? null)))->toIso8601String(), 'reason' => $data['reason'] ?? 'blocked'];
        $row->forceFill(['busy_slots' => [...$row->busySlots(), $block]])->save();

        return new JsonResponse(['id' => $block['id'], 'object' => 'block_off', 'reason' => $block['reason'], 'start' => $this->at(Date::parse($block['start'])), 'end' => $this->at(Date::parse($block['end']))], 201);
    }

    public function destroyBlockOff(string $id): Response
    {
        $row = ProviderAvailability::ensureGlobal($this->subject()->companyId);
        $left = array_values(array_filter($row->busySlots(), static fn (array $slot): bool => ($slot['id'] ?? null) !== $id || ($slot['reason'] ?? null) === 'appointment'));
        if (count($left) === count($row->busySlots())) {
            throw Problem::make('not_found', "No block-off has the id {$id}.");
        }

        $row->forceFill(['busy_slots' => $left])->save();

        return response()->noContent();
    }

    /** @return Builder<Appointment> */
    private function mine(): Builder
    {
        return Appointment::query()->where('company_id', $this->subject()->companyId);
    }

    /** @return array<string, mixed> */
    private function present(Appointment $appointment): array
    {
        return [
            'id' => $appointment->publicId(), 'object' => 'appointment', 'status' => $appointment->status,
            'scheduled_at' => $this->at($appointment->scheduled_at), 'duration_minutes' => $appointment->time_estimate_minutes,
            'details' => $appointment->details, 'contact_phone' => $appointment->contact_phone,
            'price_min_cents' => $appointment->price_min === null ? null : (int) round((float) $appointment->price_min * 100),
            'price_max_cents' => $appointment->price_max === null ? null : (int) round((float) $appointment->price_max * 100),
            'created_at' => $this->at($appointment->created_at),
        ];
    }
}
