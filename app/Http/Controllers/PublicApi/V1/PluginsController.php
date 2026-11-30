<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Actions\Developers\SubmitPluginVersionAction;
use App\Exceptions\PublicApi\Problem;
use App\Models\Developers\DeveloperAccount;
use App\Models\Oauth\OauthAppInstall;
use App\Models\Platform\ApiCaller;
use App\Models\Platform\ApiTenant;
use App\Models\Store\Plugin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** A developer's plugins on the API: who installed one, and a new version sent for review. */
final class PluginsController
{
    public function installs(string $id): JsonResponse
    {
        $plugin = $this->mine($id);
        $installs = OauthAppInstall::query()->whereIn('oauth_client_id', DB::table('oauth_clients')->where('plugin_id', $plugin->id)->select('id'))->latest('installed_at')->limit(100)->get();

        return new JsonResponse(['object' => 'list', 'data' => $installs->map(static fn (OauthAppInstall $install): array => [
            'id' => 'ins_'.$install->id, 'object' => 'plugin_install', 'scopes' => $install->granted_scopes,
            'installed_at' => $install->installed_at->toIso8601String(), 'revoked_at' => $install->revoked_at?->toIso8601String(),
        ])->values(), 'has_more' => false]);
    }

    public function submit(Request $request, string $id, SubmitPluginVersionAction $submit): JsonResponse
    {
        $plugin = $this->mine($id);
        $manifest = $request->input('manifest');
        if (! is_array($manifest)) {
            throw Problem::make('validation_failed', 'Send the plugin manifest as an object in manifest.', 'manifest');
        }

        try {
            $submission = $submit->execute($this->developer(), array_filter($manifest, is_string(...), ARRAY_FILTER_USE_KEY), $plugin);
        } catch (InvalidArgumentException $invalidArgumentException) {
            throw Problem::make('validation_failed', $invalidArgumentException->getMessage(), 'manifest');
        }

        return new JsonResponse(['id' => 'sub_'.$submission->id, 'object' => 'plugin_submission', 'version' => $submission->version, 'status' => $submission->status->value, 'sla_due_at' => $submission->sla_due_at?->toIso8601String()], 201);
    }

    private function developer(): DeveloperAccount
    {
        $tenant = ApiCaller::tenantOrNull();
        $developer = $tenant instanceof ApiTenant ? DeveloperAccount::query()->where('api_tenant_id', $tenant->id)->first() : null;

        return $developer instanceof DeveloperAccount ? $developer : throw Problem::make('scope_missing', 'Only a developer account manages plugins.', 'scope');
    }

    private function mine(string $publicId): Plugin
    {
        return Plugin::query()->where('public_id', $publicId)->where('developer_account_id', $this->developer()->id)->first() ?? throw Problem::make('not_found', "No plugin of yours has the id {$publicId}.");
    }
}
