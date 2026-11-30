<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Until E3 every key was issued with every scope there was. A key that holds all four of E2 gets
 * webhooks:manage too, as a key issued today would; a key someone narrowed by hand keeps its scopes.
 */
return new class extends Migration
{
    private const array E2_SCOPES = ['estimates:read', 'estimates:write', 'tasks:read', 'usage:read'];

    public function up(): void
    {
        DB::table('api_keys')->whereNull('revoked_at')->orderBy('id')->lazyById()->each(function (object $key): void {
            $scopes = $this->scopes($key);
            if (array_diff(self::E2_SCOPES, $scopes) !== [] || in_array('webhooks:manage', $scopes, true)) {
                return;
            }

            DB::table('api_keys')->where('id', $key->id)->update(['scopes' => json_encode([...$scopes, 'webhooks:manage'])]);
        });
    }

    public function down(): void
    {
        DB::table('api_keys')->orderBy('id')->lazyById()->each(function (object $key): void {
            $scopes = $this->scopes($key);
            if (in_array('webhooks:manage', $scopes, true)) {
                DB::table('api_keys')->where('id', $key->id)->update(['scopes' => json_encode(array_values(array_diff($scopes, ['webhooks:manage'])))]);
            }
        });
    }

    /** @return list<string> */
    private function scopes(object $key): array
    {
        $raw = property_exists($key, 'scopes') && is_string($key->scopes) ? json_decode($key->scopes, true) : null;

        return is_array($raw) ? array_values(array_filter($raw, is_string(...))) : [];
    }
};
