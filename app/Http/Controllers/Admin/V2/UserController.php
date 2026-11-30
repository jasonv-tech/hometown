<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::query()
            ->where('is_contractor', false)
            ->where('role', 'user');

        if (($q = trim($request->string('q')->toString())) !== '') {
            $normalizedPhone = preg_replace('/\D+/', '', $q);
            $query->where(function (Builder $sub) use ($q, $normalizedPhone): void {
                $sub->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
                if ($normalizedPhone !== '' && strlen(($normalizedPhone ?? '')) >= 4) {
                    $sub->orWhere('phone', 'like', "%{$normalizedPhone}%");
                }
            });
        }

        $status = Typed::filled($request->query('status'));
        if ($status !== null) {
            $query->where('is_active', $status === 'active');
        }

        $users = $query->latest('created_at')->paginate(25)->withQueryString();

        return Inertia::render('users/index', [
            'users' => [
                'data' => $users->items(),
                'meta' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ],
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function show(User $user): Response
    {
        // User has no `appointments` relation, compute the count directly.
        $appointmentsCount = Appointment::where('user_id', $user->id)->count();
        $user->setAttribute('appointments_count', $appointmentsCount);

        $appointments = Appointment::query()
            ->with(['listing:id,title', 'company:id,name'])
            ->where('user_id', $user->id)
            ->latest('scheduled_at')
            ->limit(20)
            ->get()
            ->map(fn (Appointment $a): array => [
                'id' => $a->id,
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                'status' => $a->status,
                'service' => (Typed::filled($a->display_service_title) ?? 'Appointment'),
                'contractor' => $a->company->name ?? 'Hometown',
                'price' => $a->price,
                // The range the customer was quoted, as the appointments list shows it.
                'price_min' => $a->price_min !== null ? (float) $a->price_min : null,
                'price_max' => $a->price_max !== null ? (float) $a->price_max : null,
            ]);

        $addresses = Address::query()
            ->whereIn('addressable_type', [User::class, 'User', 'user'])
            ->where('addressable_id', $user->id)
            ->latest()
            ->get(['id', 'label', 'line1', 'line2', 'city', 'state', 'zipcode', 'is_default']);

        return Inertia::render('users/detail', [
            'user' => $user,
            'appointments' => $appointments,
            'addresses' => $addresses,
        ]);
    }
}
