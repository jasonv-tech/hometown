<?php

declare(strict_types=1);

namespace App\Actions\Oauth;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Models\Oauth\OauthAppInstall;
use App\Models\Platform\ApiTenant;
use Illuminate\Support\Facades\DB;

/**
 * Ends an app's access to a pro: every token and refresh token of the client for the pro is revoked, the install
 * is closed, and the developer hears app.uninstalled with the install's id.
 */
final readonly class UninstallAppAction
{
    public function __construct(private EventEmitter $events) {}

    public function execute(OauthAppInstall $install): void
    {
        DB::transaction(static function () use ($install): void {
            $tokens = DB::table('oauth_access_tokens')->where('client_id', $install->oauth_client_id)->where('user_id', $install->user_id);
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', (clone $tokens)->select('id'))->update(['revoked' => true]);
            $tokens->update(['revoked' => true]);
            $install->forceFill(['revoked_at' => now()])->save();
        });

        $tenant = $this->developerTenant($install);
        if ($tenant instanceof ApiTenant) {
            $this->events->emit($tenant, 'live', ApiEventType::AppUninstalled, ['object' => 'app_install', 'install_id' => 'ins_'.$install->id, 'client_id' => $install->oauth_client_id, 'uninstalled_at' => now()->toIso8601String()]);
        }
    }

    /** The Estimate API account of the app's developer, where its webhooks are registered (B13 links them). */
    private function developerTenant(OauthAppInstall $install): ?ApiTenant
    {
        $developer = $install->client?->developer_account_id;
        if ($developer === null) {
            return null;
        }

        $tenantId = DB::table('developer_accounts')->where('id', $developer)->value('api_tenant_id');

        return is_numeric($tenantId) ? ApiTenant::query()->find((int) $tenantId) : null;
    }
}
