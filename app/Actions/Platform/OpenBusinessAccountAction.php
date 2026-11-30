<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\Platform\ApiTenantKind;
use App\Enums\Platform\ApiTenantStatus;
use App\Models\Company;
use App\Models\Platform\ApiTenant;
use App\Models\PricingRegion;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Str;

/** The account a pro's business keys belong to: one per company, made the first time the pro opens Developer. */
final readonly class OpenBusinessAccountAction
{
    public function execute(User $owner, Company $company): ApiTenant
    {
        $existing = ApiTenant::query()->where('company_id', $company->id)->first();
        if ($existing instanceof ApiTenant) {
            return $existing;
        }

        $slug = 'biz-'.((Typed::filled(Str::slug((string) $company->name)) ?? 'company')).'-'.$company->id;
        // The business's own pricing region, or the platform's home one: every account prices somewhere.
        $region = PricingRegion::query()->where('code', Typed::filled($company->region_code) ?? config()->string('platform.home_region'))->firstOrFail();

        return ApiTenant::query()->create([
            'owner_user_id' => $owner->id, 'company_id' => $company->id, 'kind' => ApiTenantKind::Business, 'name' => (string) ($company->name ?? 'Business'),
            'slug' => $slug, 'status' => ApiTenantStatus::Active, 'origin' => 'business', 'country_code' => $region->country_code, 'currency' => $region->currency, 'region_code' => $region->code,
            'locale' => str_starts_with((string) $owner->language, 'es') ? 'es-MX' : 'en-US', 'timezone' => $company->tz(),
            // Usage notices go where the business already gets its mail, else to the owner.
            'billing_email' => Typed::filled($company->business_email) ?? $owner->email,
            'rate_limit_per_minute' => config()->integer('platform.limits.rate_limit_per_minute'),
            'daily_request_cap' => config()->integer('platform.limits.daily_request_cap'),
        ]);
    }
}
