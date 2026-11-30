<?php

declare(strict_types=1);

namespace App\Models\Platform;

use App\Enums\Developers\DeveloperStatus;
use App\Enums\Platform\ApiKeyScope;
use App\Enums\Platform\ApiTenantKind;
use App\Enums\Platform\ApiTenantStatus;
use App\Enums\Platform\BusinessScope;
use App\Models\Concerns\BelongsToBillingCustomer;
use App\Models\Concerns\BelongsToOwner;
use App\Models\Developers\DeveloperAccount;
use App\Models\User;
use App\Support\LegalTerms;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Override;

/**
 * A business that calls the Estimate API with its own keys.
 *
 * @property int $id
 * @property string $public_id
 * @property int $owner_user_id
 * @property string $name
 * @property string $slug
 * @property ApiTenantStatus $status
 * @property string|null $origin
 * @property string $country_code
 * @property string $currency
 * @property string $locale
 * @property string|null $timezone
 * @property string|null $region_code
 * @property float|null $hourly_rate
 * @property string|null $billing_email
 * @property int|null $billing_customer_id
 * @property Carbon|null $api_version
 * @property int|null $rate_limit_per_minute
 * @property int|null $daily_request_cap
 * @property int $retention_days
 * @property array<string, mixed>|null $settings
 * @property bool $records_addon
 * @property int|null $monthly_credit_cap
 * @property string|null $terms_version the version of the API Terms and the DPA, versioned together, it accepted
 * @property Carbon|null $terms_accepted_at
 * @property Carbon|null $dpa_accepted_at
 * @property ApiTenantKind $kind
 * @property int|null $company_id
 */
class ApiTenant extends Model
{
    use BelongsToBillingCustomer;
    use BelongsToOwner;
    use SoftDeletes;

    protected $fillable = [
        'public_id', 'owner_user_id', 'name', 'slug', 'status', 'origin', 'country_code', 'currency', 'locale',
        'timezone', 'region_code', 'hourly_rate', 'billing_email', 'billing_customer_id', 'api_version',
        'rate_limit_per_minute', 'daily_request_cap', 'retention_days', 'settings',
        'auto_pause_on_anomaly_test', 'auto_pause_on_anomaly_live', 'records_addon', 'terms_version',
        'terms_accepted_at', 'dpa_accepted_at', 'kind', 'company_id',
    ];

    /** @return HasMany<ApiKey, $this> */
    public function keys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    /** What the account's usable lots of one environment still hold. */
    public function creditBalance(string $environment = 'live'): int
    {
        return BillingCustomer::forTenant($this)->balance($environment);
    }

    /** @return list<string> the scopes a key of this tenant may carry: the Records ones only with the add-on, the business ones on a pro's own account */
    public function grantableScopes(): array
    {
        if ($this->kind === ApiTenantKind::Business) {
            return BusinessScope::values();
        }

        $scopes = $this->records_addon ? array_values(array_diff(ApiKeyScope::values(), [ApiKeyScope::PluginsRead->value, ApiKeyScope::PluginsWrite->value])) : ApiKeyScope::withoutRecords();
        // The plugin scopes belong to a working developer account only.
        $developer = DeveloperAccount::query()->where('api_tenant_id', $this->id)->where('status', DeveloperStatus::Active)->exists();

        return $developer ? [...$scopes, ApiKeyScope::PluginsRead->value, ApiKeyScope::PluginsWrite->value] : $scopes;
    }

    /**
     * Erases every customer and record of both environments, kept with the Records add-on.
     *
     * @return array{customers: int, records: int} how many rows went
     */
    public function eraseRecords(): array
    {
        $customers = ApiTenantCustomer::query()->withoutGlobalScopes()->where('api_tenant_id', $this->id)->delete();
        $records = ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $this->id)->delete();

        return ['customers' => is_int($customers) ? $customers : 0, 'records' => is_int($records) ? $records : 0];
    }

    /** Opened by its owner, from the portal or from the open edition's link, rather than by the team. */
    public function selfServe(): bool
    {
        return in_array($this->origin, ['portal', 'community'], true);
    }

    /** Who made a change to the account: its owner, someone else at Hometown, or no one (Hometown on its own). */
    public function actorOf(mixed $actorId): string
    {
        return match (true) {
            $actorId === null => 'system',
            is_numeric($actorId) && (int) $actorId === $this->owner_user_id => 'you',
            default => 'team',
        };
    }

    /** Serving calls: active, or past due on a payment, which does not cut it off. */
    public function isActive(): bool
    {
        return $this->status === ApiTenantStatus::Active || $this->status === ApiTenantStatus::PastDue;
    }

    public function acceptedCurrentTerms(): bool
    {
        return $this->terms_version === LegalTerms::current() && $this->terms_accepted_at !== null && $this->dpa_accepted_at !== null;
    }

    /** A live key of this tenant is refused: the current version is not accepted and the grace is over. */
    public function liveBlockedByTerms(): bool
    {
        return ! $this->acceptedCurrentTerms() && now()->greaterThan(LegalTerms::graceEndsAt());
    }

    /**
     * Each requirement of a live key and whether the account meets it, in the order to do them. Accounts Hometown
     * opened by hand are checked by the team instead, apart from the terms, which every account accepts.
     *
     * @return array<'terms'|'email'|'phone'|'card', bool>
     */
    public function liveKeySteps(User $owner): array
    {
        $steps = ['terms' => $this->acceptedCurrentTerms()];
        if (! $this->selfServe()) {
            return $steps;
        }

        return $steps + [
            'email' => $owner->email_verified_at !== null,
            'phone' => is_string($owner->phone) && trim($owner->phone) !== '',
            // A Stripe customer is not enough: the card is on file once a setup or payment Checkout completes.
            'card' => $this->billingCustomer?->card_on_file === true,
        ];
    }

    /** The first requirement of a live key still missing, in the reader's language, or null when one may be made. */
    public function liveKeyBlocker(User $owner): ?string
    {
        $missing = array_search(false, $this->liveKeySteps($owner), true);
        $message = is_string($missing) ? __('developer.live_'.$missing) : null;

        return is_string($message) ? $message : null;
    }

    /** Counts one test estimate against the day's allowance of every test key; false when it is spent. */
    public function takeTestEstimate(): bool
    {
        $counter = $this->testEstimateCounter();
        Cache::add($counter, 0, now()->addDay());

        return Cache::increment($counter) <= self::testEstimateCap();
    }

    public function testEstimatesToday(): int
    {
        $used = Cache::get($this->testEstimateCounter(), 0);

        return min(is_numeric($used) ? (int) $used : 0, self::testEstimateCap());
    }

    /** What the test keys of one account may estimate each day, sandbox inputs included. */
    public static function testEstimateCap(): int
    {
        return config()->integer('platform.limits.sandbox_daily_cap');
    }

    /** Customers and records kept with the Records add-on in one environment, counted together against the cap. */
    public function recordsStored(string $environment): int
    {
        return ApiTenantCustomer::query()->withoutGlobalScopes()->where('api_tenant_id', $this->id)->where('environment', $environment)->count()
            + ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $this->id)->where('environment', $environment)->count();
    }

    /** Whether $adding more rows fit under platform.limits.records_cap. */
    public function hasRoomForRecords(string $environment, int $adding = 1): bool
    {
        return $this->recordsStored($environment) + $adding <= config()->integer('platform.limits.records_cap');
    }

    /** The highest live count reported since $since, $count included: the figure the add-on bills for the period. */
    public function highestRecordsReportedSince(DateTimeInterface $since, int $count): int
    {
        $from = Date::instance($since)->toDateString();
        $highest = $count;
        ApiTenantEvent::query()->where('api_tenant_id', $this->id)->where('event', 'records_stored')
            ->where('created_at', '>=', Date::instance($since)->subDay())->get(['details'])
            ->each(static function (ApiTenantEvent $event) use ($from, &$highest): void {
                $day = data_get($event->details, 'day');
                $counted = data_get($event->details, 'count');
                if (is_string($day) && $day >= $from && is_int($counted)) {
                    $highest = max($highest, $counted);
                }
            });

        return $highest;
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (self $tenant): void {
            $tenant->public_id ??= 'tn_'.Str::ulid();
        });
        // A deleted account takes its end customers with it, though the tenant row itself is only soft deleted.
        static::deleted(static function (self $tenant): void {
            $tenant->eraseRecords();
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ApiTenantStatus::class,
            'kind' => ApiTenantKind::class,
            'hourly_rate' => 'float',
            'api_version' => 'date:Y-m-d',
            'rate_limit_per_minute' => 'integer',
            'daily_request_cap' => 'integer',
            'retention_days' => 'integer',
            'settings' => 'array',
            'auto_pause_on_anomaly_test' => 'boolean',
            'auto_pause_on_anomaly_live' => 'boolean',
            'records_addon' => 'boolean',
            'terms_accepted_at' => 'datetime',
            'dpa_accepted_at' => 'datetime',
        ];
    }

    private function testEstimateCounter(): string
    {
        return 'platform:sandbox:'.$this->id.':'.now()->format('Y-m-d');
    }
}
