<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\V2\Admins\SaveAdminRequest;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    private const array ROLES = ['super_admin', 'admin', 'support', 'listings_manager', 'appointments_manager'];

    public function index(Request $request): Response
    {
        $query = User::whereIn('role', self::ROLES);

        $query->searchedFor($request->string('q')->toString());

        $admins = $query->latest()->paginate(25)->withQueryString();

        return Inertia::render('admins/index', [
            'admins' => [
                'data' => $admins->items(),
                'meta' => [
                    'current_page' => $admins->currentPage(),
                    'last_page' => $admins->lastPage(),
                    'per_page' => $admins->perPage(),
                    'total' => $admins->total(),
                ],
            ],
            'filters' => $request->only(['q']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admins/create', [
            'roles' => self::ROLES,
        ]);
    }

    public function store(SaveAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make(Typed::string($data['password'] ?? null));
        $data['is_active'] ??= true;

        (new User)->fill($data)->save();

        return to_route('admin.v2.admins.index')->with('success', 'Admin added. Share the password with them; they can change it in their profile.');
    }

    public function edit(User $admin): Response
    {
        abort_unless(in_array($admin->role, self::ROLES, true), 404);

        return Inertia::render('admins/edit', [
            'admin' => $admin->only(['id', 'first_name', 'last_name', 'email', 'phone', 'role', 'is_active']),
            'roles' => self::ROLES,
        ]);
    }

    public function update(SaveAdminRequest $request, User $admin): RedirectResponse
    {
        abort_unless(in_array($admin->role, self::ROLES, true), 404);

        $data = $request->validated();
        if (! Typed::given($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make(Typed::string($data['password'] ?? null));
        }

        $admin->fill($data)->save();

        return to_route('admin.v2.admins.index')->with('success', 'Admin updated.');
    }

    public function destroy(Request $request, User $admin): RedirectResponse
    {
        abort_unless(in_array($admin->role, self::ROLES, true), 404);
        abort_if($admin->id === $this->actor($request)->id, 422, 'You can’t delete your own admin account.');
        abort_if(! $this->actor($request)->isSuperAdmin() && $admin->isSuperAdmin(), 403, 'Only a super admin can remove a super admin.');
        $admin->delete();

        return to_route('admin.v2.admins.index')->with('success', 'Admin removed.');
    }
}
