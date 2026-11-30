<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer\Concerns;

use App\Http\Resources\Portal\PortalUserResource;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The developer portal works on the account the signed-in user owns, and renders every page through the
 * one Blade view, with the user reduced to what the shell shows and the page's props as JSON.
 */
trait ServesTheTenantOwner
{
    private function tenant(): ?ApiTenant
    {
        return ApiTenant::query()->where('owner_user_id', Auth::id())->orderBy('id')->first();
    }

    private function tenantOrFail(): ApiTenant
    {
        return $this->tenant() ?? abort(404);
    }

    private function actorId(): ?int
    {
        $id = Auth::id();

        return $id === null ? null : (int) $id;
    }

    /** @param array<string, mixed> $props */
    private function page(string $page, string $title, array $props): View
    {
        $user = Auth::user();

        return view('web.portal.page', [
            'page' => $page,
            'title' => $title,
            'user' => $user instanceof User ? PortalUserResource::of($user) : null,
            'props' => [...$props, 'startIn' => $this->startingEnvironment()],
        ]);
    }

    /** Where the lists open: live once the account has a live key, test before that. */
    private function startingEnvironment(): string
    {
        $tenant = $this->tenant();
        $live = $tenant instanceof ApiTenant && ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)
            ->where('environment', 'live')->whereNull('revoked_at')->exists();

        return $live ? 'live' : 'test';
    }
}
