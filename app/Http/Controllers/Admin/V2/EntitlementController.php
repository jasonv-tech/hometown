<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The team grants a pro a feature for a time, with a reason the row keeps, or ends a grant it made. */
final class EntitlementController extends Controller
{
    public function grant(Request $request, EntitlementWriter $rights): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'email' => ['required', 'email', 'exists:users,email'],
            'feature' => ['required', 'string', 'max:80', 'regex:/^(plugin|bundle)\.[a-z0-9-]+$|^[a-z0-9_]+\.[a-z0-9_.]+$/'],
            'days' => ['required', 'integer', 'in:7,30,90,180,365'],
            'note' => ['required', 'string', 'min:3', 'max:200'],
        ]);
        $user = User::query()->where('email', ($data['email'] ?? null))->firstOrFail();
        $rights->grant($user, Typed::string($data['feature'] ?? null), EntitlementSource::Admin, 'admin:panel:'.Str::ulid(), now()->addDays(Typed::int($data['days'] ?? null)), grantedBy: $request->user()?->id, metadata: ['note' => ($data['note'] ?? null)]);

        return back()->with('success', Typed::string($data['feature'] ?? null).' granted to '.$user->email.' for '.Typed::int($data['days'] ?? null).' days.');
    }

    public function revoke(Request $request, EntitlementWriter $rights): RedirectResponse
    {
        $data = ValidInput::of($request->all(), ['email' => ['required', 'email', 'exists:users,email'], 'source_ref' => ['required', 'string', 'starts_with:admin:']]);
        $user = User::query()->where('email', ($data['email'] ?? null))->firstOrFail();
        $ended = $rights->revoke($user, EntitlementSource::Admin, Typed::string($data['source_ref'] ?? null));

        return back()->with('success', $ended > 0 ? 'The grant ended.' : 'There was no running grant with that reference.');
    }
}
