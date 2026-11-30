<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Support\LegalTerms;
use Illuminate\Support\Facades\DB;

/** The account owner accepts the current API Terms and Data Processing Agreement; the event keeps who, when, from where and which version. */
final readonly class AcceptLegalTermsAction
{
    public function __invoke(ApiTenant $tenant, int $actorId, ?string $ip): void
    {
        DB::transaction(function () use ($tenant, $actorId, $ip): void {
            $now = now();
            $tenant->forceFill(['terms_version' => LegalTerms::current(), 'terms_accepted_at' => $now, 'dpa_accepted_at' => $now])->save();
            ApiTenantEvent::query()->create([
                'api_tenant_id' => $tenant->id, 'event' => 'terms_accepted', 'actor_user_id' => $actorId, 'ip' => $ip,
                'details' => ['version' => LegalTerms::current()],
            ]);
        });
    }
}
