<?php

declare(strict_types=1);

namespace App\Models\Store;

use App\Enums\Store\PluginInstallStatus;
use App\Models\Concerns\BelongsToPlugin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * A plugin a pro turned on, with its settings and where its right came from.
 *
 * @property int $id
 * @property int $plugin_id
 * @property int $user_id
 * @property int|null $company_id
 * @property PluginInstallStatus $status
 * @property array<string, mixed>|null $settings
 * @property list<string>|null $granted_scopes
 * @property list<string>|null $pending_scopes
 * @property string|null $entitlement_source
 * @property Carbon $installed_at
 * @property Carbon|null $removed_at
 */
class PluginInstall extends Model
{
    use BelongsToPlugin;

    protected $fillable = [
        'plugin_id', 'user_id', 'company_id', 'status', 'settings', 'granted_scopes', 'pending_scopes', 'entitlement_source', 'installed_at', 'removed_at',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => PluginInstallStatus::class, 'settings' => 'array', 'granted_scopes' => 'array', 'pending_scopes' => 'array',
            'installed_at' => 'datetime', 'removed_at' => 'datetime',
        ];
    }
}
