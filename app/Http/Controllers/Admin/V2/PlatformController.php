<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Platform\ReadPlatformOverviewAction;
use App\Enums\Platform\ApiTenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Estimate API from the team's side: what each account paid and cost, how far along it is, and the same
 * actions as platform:tenant (activate, suspend, grant credits with a reason the history keeps).
 */
final class PlatformController extends Controller
{
    public function index(Request $request, ReadPlatformOverviewAction $overview): Response
    {
        $asked = $request->integer('days', 30);

        return Inertia::render('platform/index', $overview->execute(in_array($asked, ReadPlatformOverviewAction::WINDOWS, true) ? $asked : 30));
    }

    public function status(Request $request, ApiTenant $tenant): RedirectResponse
    {
        Validator::validate($request->all(), ['status' => ['required', 'in:active,suspended']]);
        $status = ApiTenantStatus::from($request->string('status')->toString());
        $tenant->forceFill(['status' => $status])->save();
        ApiTenantEvent::query()->create([
            'api_tenant_id' => $tenant->id, 'event' => $status === ApiTenantStatus::Active ? 'activated' : 'suspended',
            'actor_user_id' => $this->actor($request)->id, 'ip' => $request->ip(),
        ]);

        return back()->with('success', $status === ApiTenantStatus::Active ? "{$tenant->name} is active." : "{$tenant->name} is suspended.");
    }

    public function grant(Request $request, ApiTenant $tenant, GrantCreditsAction $credits): RedirectResponse
    {
        Validator::validate($request->all(), [
            'credits' => ['required', 'integer', 'min:1', 'max:1000000'],
            'expires_in_days' => ['nullable', 'integer', 'in:30,90,365'],
            'note' => ['required', 'string', 'min:3', 'max:200'],
        ], ['note.required' => 'Say why: the reason stays in the grant history.']);
        $amount = $request->integer('credits');
        $expires = $request->filled('expires_in_days') ? now()->addDays($request->integer('expires_in_days'))->endOfDay() : null;
        $credits->execute($tenant, $amount, $expires, 'admin', 'panel-'.Str::ulid(), $request->string('note')->toString(), $this->actor($request)->id);

        return back()->with('success', number_format($amount)." credits granted to {$tenant->name}.");
    }
}
