<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Who can do what in the panel: each role, how many people hold it and its permissions by area. */
class RoleController extends Controller
{
    public function index(): Response
    {
        $people = $this->peoplePerRole();
        $roles = Role::query()
            ->with('permissions:id,name,group')
            ->orderBy('id')
            ->get()
            ->map(fn (Role $role): array => [
                'slug' => $role->slug,
                'name' => $role->name,
                'description' => $role->description,
                'people' => (int) ($people[$role->slug] ?? 0),
                // A super admin passes every check without a permission row.
                'everything' => $role->slug === 'super_admin',
                'areas' => $role->permissions
                    ->groupBy(fn (Permission $permission): string => $permission->group !== null && $permission->group !== '' ? $permission->group : 'other')
                    ->map(fn (\Illuminate\Database\Eloquent\Collection $permissions, int|string $group): array => [
                        'area' => ucfirst(str_replace(['_', '.'], ' ', (string) $group)),
                        'permissions' => $permissions->pluck('name')->sort()->values(),
                    ])
                    ->sortBy('area')
                    ->values(),
            ]);

        return Inertia::render('roles/index', ['roles' => $roles]);
    }

    /**
     * A role is held through the user's own column or the user_roles table, as
     * the permission check reads it; someone holding it both ways counts once.
     *
     * @return Collection<string, int>
     */
    private function peoplePerRole(): Collection
    {
        $byColumn = User::query()->toBase()->whereNotNull('role')->select(['users.id as user_id', 'users.role as slug']);
        $byTable = User::query()->toBase()
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->select(['users.id as user_id', 'roles.slug']);

        return DB::query()->fromSub($byColumn->union($byTable), 'held')
            ->groupBy('slug')
            ->selectRaw('slug, count(distinct user_id) as people')
            ->pluck('people', 'slug')
            ->mapWithKeys(static fn (mixed $people, int|string $slug): array => [(string) $slug => Typed::int($people)]);
    }
}
