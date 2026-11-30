<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Role;
use App\Models\UserPermission;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The team: who works in the back office, and what each role or a grant of its own lets them do. */
trait HoldsABackOfficeRole
{
    /** @return HasMany<UserPermission, $this> */
    public function userPermissions(): HasMany
    {
        return $this->hasMany(UserPermission::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    public function isAdmin(): bool
    {
        if (in_array($this->role, self::BACKOFFICE_ROLES, true)) {
            return true;
        }

        return $this->roles()
            ->whereIn('slug', self::BACKOFFICE_ROLES)
            ->exists();
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        return $this->roles()->where('slug', 'super_admin')->exists();
    }

    /** A grant or a denial of their own wins over what their roles allow. */
    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $userPerm = $this->userPermissions()
            ->whereHas('permission', static function (QueryBuilder $q) use ($permission): void {
                $q->where('slug', $permission);
            })
            ->first();

        if ($userPerm !== null) {
            return $userPerm->granted;
        }

        $roleSlugs = array_values(array_unique(array_filter([$this->role, ...$this->roles()->pluck('slug')->all()], is_string(...))));

        if ($roleSlugs === []) {
            return false;
        }

        return Role::query()
            ->whereIn('slug', $roleSlugs)
            ->whereHas('permissions', static function (QueryBuilder $q) use ($permission): void {
                $q->where('slug', $permission);
            })
            ->exists();
    }

    /**
     * The team's accounts, by their own column or by a role in user_roles, as isAdmin() reads them.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function backOffice(Builder $query): void
    {
        $query->where(fn (QueryBuilder $q): QueryBuilder => $q->whereIn('role', self::BACKOFFICE_ROLES)
            ->orWhereHas('roles', fn (QueryBuilder $roles): QueryBuilder => $roles->whereIn('slug', self::BACKOFFICE_ROLES)));
    }
}
