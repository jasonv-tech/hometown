<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2\Store;

use App\Http\Controllers\Controller;
use App\Models\Store\PluginInstall;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** Who turned a plugin on, newest first, for the store page's drawer. */
final class InstallController extends Controller
{
    public function index(int $plugin): JsonResponse
    {
        $installs = PluginInstall::query()->where('plugin_id', $plugin)->latest('installed_at')->limit(200)->get();
        $users = User::query()->whereIn('id', $installs->pluck('user_id'))->get(['id', 'email', 'first_name', 'last_name'])->keyBy('id');

        return response()->json(['data' => $installs->map(static fn (PluginInstall $install): array => [
            'user' => $users->get($install->user_id)?->email, 'status' => $install->status->value,
            'source' => $install->entitlement_source, 'installed_at' => $install->installed_at->toIso8601String(),
        ])->values()->all()]);
    }
}
