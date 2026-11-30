<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Notification;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Override;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'admin-v2';

    #[Override]
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    #[Override]
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user !== null ? $this->userOf($user) : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'csrf_token' => csrf_token(...),
            // Tickets waiting on the team, for the support button in the top bar.
            'open_tickets' => fn (): int => ($user !== null) && $user->isAdmin()
                ? SupportTicket::whereIn('status', ['open', 'in_progress'])->count()
                : 0,
            // Unread chat messages, for the sidebar's chat badge.
            'chat_unread_count' => fn (): int => $user !== null
                ? (int) Notification::where('receiver_id', $user->id)
                    ->where('type', 'chat_message_received')
                    ->where('is_read', false)
                    ->count()
                : 0,
        ];
    }

    /**
     * The signed-in user as every page reads it, with the permission slugs of their legacy role and every other role.
     *
     * @return array<string, mixed>
     */
    private function userOf(User $user): array
    {
        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'role' => $user->role,
            'profile_picture' => $user->profile_picture,
            'language' => $user->language,
            'timezone' => $user->timezone,
            'is_super_admin' => $user->isSuperAdmin(),
            // Flat list of permission slugs across the user's legacy role + every many-to-many role. The
            // frontend uses this to hide nav items / buttons it can't reach. Source of truth is still the
            // backend middleware.
            'permissions' => Role::query()
                ->where(function (Builder $q) use ($user): void {
                    $q->where('slug', $user->role)
                        ->orWhereIn('id', $user->roles()->pluck('roles.id'));
                })
                ->with('permissions:id,slug')
                ->get()
                ->flatMap(fn (Role $r) => $r->permissions->pluck('slug'))
                ->unique()
                ->values()
                ->all(),
        ];
    }
}
