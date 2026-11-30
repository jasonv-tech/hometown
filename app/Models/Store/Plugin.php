<?php

declare(strict_types=1);

namespace App\Models\Store;

use App\Enums\Store\PluginActivationKind;
use App\Enums\Store\PluginPricingModel;
use App\Enums\Store\PluginStatus;
use App\Models\Developers\DeveloperAccount;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A plugin of the store: catalog, right and configuration. Its feature plugin.<slug> grants its feature keys;
 * a bundle grants all it lists, and has no shelf.
 *
 * @property int $id
 * @property string $public_id
 * @property string $slug
 * @property string|null $category
 * @property string $platform
 * @property PluginActivationKind $activation_kind
 * @property list<string> $feature_keys
 * @property list<string>|null $ai_feature_keys
 * @property array<string, mixed> $manifest
 * @property array<string, mixed>|null $settings_schema
 * @property array<string, mixed>|null $default_config
 * @property PluginPricingModel $pricing_model
 * @property int $monthly_price_cents
 * @property int $one_time_price_cents
 * @property int $ai_monthly_price_cents
 * @property string $currency
 * @property int $included_credits
 * @property string|null $revenuecat_entitlement_id
 * @property string|null $stripe_price_id
 * @property string|null $stripe_one_time_price_id
 * @property string|null $stripe_ai_price_id
 * @property string|null $apple_sku
 * @property string|null $google_sku
 * @property bool $is_first_party
 * @property-read DeveloperAccount|null $developerAccount
 * @property string $version
 * @property PluginStatus $status
 * @property Carbon|null $published_at
 * @property string|null $min_app_version
 * @property int $sort_order
 */
class Plugin extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_id', 'slug', 'category', 'platform', 'activation_kind', 'feature_keys', 'ai_feature_keys', 'manifest', 'settings_schema',
        'default_config', 'pricing_model', 'monthly_price_cents', 'one_time_price_cents', 'ai_monthly_price_cents', 'currency',
        'included_credits', 'revenuecat_entitlement_id', 'stripe_price_id', 'stripe_one_time_price_id', 'stripe_ai_price_id',
        'apple_sku', 'google_sku', 'is_first_party', 'developer_account_id', 'version', 'status',
        'published_at', 'min_app_version', 'sort_order',
    ];

    /** The feature a purchase of this plugin grants. */
    public function feature(): string
    {
        return ($this->activation_kind === PluginActivationKind::Bundle ? 'bundle.' : 'plugin.').Str::after($this->slug, 'bundle-');
    }

    /** The feature the AI subscription of a one-time plugin grants: plugin.<slug>.ai. */
    public function aiFeature(): string
    {
        return $this->feature().'.ai';
    }

    /** It sells its AI as a monthly charge on top of the purchase. */
    public function sellsAi(): bool
    {
        return $this->pricing_model === PluginPricingModel::OneTime && $this->ai_monthly_price_cents > 0 && $this->ai_feature_keys !== null && $this->ai_feature_keys !== [];
    }

    /** @return HasMany<PluginTranslation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(PluginTranslation::class);
    }

    /** @return HasMany<PluginInstall, $this> */
    public function installs(): HasMany
    {
        return $this->hasMany(PluginInstall::class);
    }

    /** @return BelongsTo<DeveloperAccount, $this> */
    public function developerAccount(): BelongsTo
    {
        return $this->belongsTo(DeveloperAccount::class);
    }

    /** Who built it, as a card credits it: Hometown for its own, else the developer's name. */
    public function developerName(): string
    {
        return $this->is_first_party || ! $this->developerAccount instanceof DeveloperAccount ? 'Hometown Workforce' : $this->developerAccount->name;
    }

    /** The translation in the locale, else in English. */
    public function translation(string $locale): ?PluginTranslation
    {
        $all = $this->relationLoaded('translations') ? $this->translations : $this->translations()->get();

        return $all->firstWhere('locale', $locale) ?? $all->firstWhere('locale', 'en');
    }

    /**
     * Published plugins with a shelf, as the store lists them.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('status', PluginStatus::Published)->whereNotNull('category')->orderBy('sort_order')->orderBy('slug');
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(static function (self $plugin): void {
            $plugin->public_id = is_string($plugin->getAttribute('public_id')) && $plugin->getAttribute('public_id') !== '' ? $plugin->public_id : 'plg_'.Str::ulid();
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'activation_kind' => PluginActivationKind::class, 'pricing_model' => PluginPricingModel::class, 'status' => PluginStatus::class,
            'feature_keys' => 'array', 'ai_feature_keys' => 'array', 'manifest' => 'array', 'settings_schema' => 'array', 'default_config' => 'array',
            'monthly_price_cents' => 'integer', 'one_time_price_cents' => 'integer', 'ai_monthly_price_cents' => 'integer', 'included_credits' => 'integer', 'is_first_party' => 'boolean',
            'published_at' => 'datetime', 'sort_order' => 'integer',
        ];
    }
}
