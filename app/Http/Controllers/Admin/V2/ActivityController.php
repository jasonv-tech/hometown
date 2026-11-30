<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\AppointmentHistory;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim($request->string('q', '')->toString());

        $activities = AppointmentHistory::with([
            'appointment.user:id,first_name,last_name',
            'actor:id,first_name,last_name',
        ])
            // An appointment number, or a word from the customer's name or the note.
            ->when($q !== '', fn (Builder $query): Builder => ctype_digit(ltrim($q, '#'))
                ? $query->where('appointment_id', (int) ltrim($q, '#'))
                : $query->where(fn (Builder $match): Builder => $match
                    ->where('note', 'like', "%{$q}%")
                    ->orWhereHas('appointment.user', fn (Builder $user): Builder => $user
                        ->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%"))))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $items = $this->itemsOf($activities);

        return Inertia::render('activities/index', [
            'activities' => [
                'data' => $items,
                'meta' => [
                    'current_page' => $activities->currentPage(),
                    'last_page' => $activities->lastPage(),
                    'per_page' => $activities->perPage(),
                    'total' => $activities->total(),
                ],
            ],
        ]);
    }

    /**
     * Each history entry as the activity list shows it.
     *
     * @param  LengthAwarePaginator<int, AppointmentHistory>  $activities
     * @return Collection<int, array{id: int, status: string, status_label: string, note: string|null, actor: string, appointment: array{id: int, user: array{id: int, first_name: string|null, last_name: string|null}|null}|null, created_at: string|null}>
     */
    private function itemsOf(LengthAwarePaginator $activities): Collection
    {
        return collect($activities->items())->map(function (AppointmentHistory $h): array {
            $status = AppointmentStatus::fromStored($h->status);

            return [
                'id' => $h->id,
                'status' => $h->status,
                'status_label' => $status?->label() ?? "Status {$h->status}",
                'note' => $h->readableNote(),
                'actor' => $h->actor !== null ? trim("{$h->actor->first_name} {$h->actor->last_name}") : 'System',
                'appointment' => $h->appointment !== null ? [
                    'id' => $h->appointment->id,
                    'user' => $h->appointment->user !== null ? [
                        'id' => $h->appointment->user->id,
                        'first_name' => $h->appointment->user->first_name,
                        'last_name' => $h->appointment->user->last_name,
                    ] : null,
                ] : null,
                'created_at' => $h->created_at?->toIso8601String(),
            ];
        });
    }
}
