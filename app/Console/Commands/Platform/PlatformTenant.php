<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Actions\Billing\SyncStripeTaxProfileAction;
use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Platform\ActivateRecordsAddonAction;
use App\Actions\Platform\SetMonthlyCreditCapAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use App\Models\PricingRegion;
use App\Models\User;
use App\Services\Platform\ApiKeyService;
use App\Services\Platform\PublicOpening;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * The team's hands on the Estimate API, the same actions as the panel: create a tenant, grant credits,
 * make a key, suspend or resume it, turn the Records add-on on or off, set its monthly cap and its
 * tax status, or show it. A live key meets the same requirements as one made in the dashboard.
 */
final class PlatformTenant extends Command
{
    protected $signature = 'platform:tenant {action : create|grant|key|suspend|resume|records|cap|tax|show} {slug?}
        {--name=} {--owner=} {--region=US-MS} {--locale=} {--timezone=} {--rate= : the tenant\'s own hourly rate}
        {--activate} {--credits=} {--expires= : Y-m-d} {--note=} {--environment=test} {--cidr=*} {--key-name=Default}
        {--off : records, cap or tax: turn it off}';

    protected $description = 'Create, fund, key, cap, suspend or show an Estimate API tenant';

    public function handle(): int
    {
        if ($this->argument('action') === 'create') {
            return $this->create();
        }

        $tenant = ApiTenant::query()->where('slug', (string) $this->argument('slug'))->first();
        if ($tenant === null) {
            $this->error('No tenant with that slug.');

            return self::FAILURE;
        }

        return match ($this->argument('action')) {
            'grant' => $this->grant($tenant),
            'key' => $this->key($tenant),
            'suspend', 'resume' => $this->status($tenant),
            'records' => $this->records($tenant),
            'cap' => $this->cap($tenant),
            'tax' => $this->tax($tenant),
            default => $this->show($tenant),
        };
    }

    private function grant(ApiTenant $tenant): int
    {
        $amount = (int) $this->option('credits');
        if ($amount <= 0) {
            $this->error('--credits must be a positive number.');

            return self::FAILURE;
        }

        $expires = $this->text('expires');
        resolve(GrantCreditsAction::class)->execute($tenant, $amount, $expires === null ? null : Date::parse($expires)->endOfDay(), 'admin', 'cli-'.Str::ulid(), $this->text('note'));
        $this->info("Granted {$amount} credits. Balance: ".$tenant->creditBalance().'.');

        return self::SUCCESS;
    }

    private function key(ApiTenant $tenant): int
    {
        $env = ApiKeyEnvironment::from((string) $this->option('environment'));
        $cidrs = array_values(array_filter((array) $this->option('cidr'), static fn (mixed $cidr): bool => is_string($cidr) && $cidr !== ''));
        $owner = $tenant->owner;
        $unmet = $env === ApiKeyEnvironment::Live && $owner instanceof User ? $tenant->liveKeyBlocker($owner) : null;
        $problem = match (true) {
            $unmet !== null => $unmet,
            $env === ApiKeyEnvironment::Live && resolve(PublicOpening::class)->requiresAllowlist() && $cidrs === [] => 'A live key needs --cidr while the API is in private beta.',
            default => null,
        };
        if ($problem !== null) {
            $this->error($problem);

            return self::FAILURE;
        }

        [$key, $secret] = resolve(ApiKeyService::class)->issue($tenant, $env, (string) $this->option('key-name'), $tenant->grantableScopes(), $cidrs === [] ? null : $cidrs);
        $this->info("Key {$key->public_id} ({$env->value}). The secret is shown once:");
        $this->line($secret);

        return self::SUCCESS;
    }

    private function status(ApiTenant $tenant): int
    {
        $status = $this->argument('action') === 'suspend' ? ApiTenantStatus::Suspended : ApiTenantStatus::Active;
        $tenant->forceFill(['status' => $status])->save();
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => $status === ApiTenantStatus::Active ? 'activated' : 'suspended', 'details' => ['via' => 'cli']]);
        $this->info("{$tenant->slug} is {$status->value}.");

        return self::SUCCESS;
    }

    private function records(ApiTenant $tenant): int
    {
        $on = ! $this->option('off');
        resolve(ActivateRecordsAddonAction::class)($tenant, $on);
        $this->info($on ? "The Records add-on is on for {$tenant->slug}." : "The Records add-on is off for {$tenant->slug}; its data stays.");

        return self::SUCCESS;
    }

    private function cap(ApiTenant $tenant): int
    {
        $cap = $this->option('off') ? null : (int) $this->option('credits');
        if ($cap !== null && $cap <= 0) {
            $this->error('cap needs --credits=N, or --off to lift it.');

            return self::FAILURE;
        }

        resolve(SetMonthlyCreditCapAction::class)->execute($tenant, $cap, null, 'cli');
        $this->info($cap === null ? "{$tenant->slug} has no monthly cap." : "{$tenant->slug} may spend ".number_format($cap).' live credits a month.');

        return self::SUCCESS;
    }

    private function tax(ApiTenant $tenant): int
    {
        $customer = BillingCustomer::forTenant($tenant);
        $customer->forceFill(['tax_status' => $this->option('off') ? null : 'exempt'])->save();
        if (is_string($customer->stripe_customer_id) && $customer->stripe_customer_id !== '') {
            resolve(SyncStripeTaxProfileAction::class)->execute($customer);
        }

        $this->info($customer->tax_status === 'exempt' ? "{$tenant->slug} is billed without tax." : "{$tenant->slug} is billed with tax.");

        return self::SUCCESS;
    }

    private function show(ApiTenant $tenant): int
    {
        $this->table(['field', 'value'], [
            ['id', $tenant->public_id], ['name', $tenant->name], ['status', $tenant->status->value], ['region', (string) $tenant->region_code],
            ['currency', (string) $tenant->currency], ['api_version', $tenant->api_version?->format('Y-m-d') ?? '-'],
            ['balance', (string) $tenant->creditBalance()], ['monthly cap', $tenant->monthly_credit_cap === null ? '-' : (string) $tenant->monthly_credit_cap],
            ['keys', (string) $tenant->keys()->whereNull('revoked_at')->count()],
        ]);

        return self::SUCCESS;
    }

    private function create(): int
    {
        $owner = User::query()->where('email', $this->text('owner'))->first();
        $region = PricingRegion::query()->where('code', $this->text('region'))->first();
        $name = $this->text('name');
        if ($owner === null || $region === null || $name === null) {
            $this->error("create needs --name, --owner (an existing account's email) and a known --region.");

            return self::FAILURE;
        }

        $slug = Str::slug($name);
        $slug = ApiTenant::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug;

        $tenant = ApiTenant::query()->create([
            'owner_user_id' => $owner->id, 'name' => $name, 'slug' => $slug, 'origin' => 'admin',
            'status' => $this->option('activate') ? ApiTenantStatus::Active : ApiTenantStatus::Pending,
            'country_code' => $region->country_code, 'currency' => $region->currency,
            'locale' => $this->text('locale') ?? $region->default_locale,
            'timezone' => $this->text('timezone') ?? $region->default_timezone,
            'region_code' => $region->code, 'hourly_rate' => $this->option('rate') !== null ? (float) $this->option('rate') : null,
            'billing_email' => $owner->email,
            'rate_limit_per_minute' => (int) config('platform.limits.rate_limit_per_minute'),
            'daily_request_cap' => (int) config('platform.limits.daily_request_cap'),
        ]);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => $tenant->isActive() ? 'activated' : 'created', 'details' => ['via' => 'cli']]);
        $this->info("Tenant {$tenant->public_id} ({$tenant->slug}) is {$tenant->status->value}.");

        return self::SUCCESS;
    }

    /** An option's text, or null when it was not given or left empty. */
    private function text(string $option): ?string
    {
        $value = $this->option($option);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
