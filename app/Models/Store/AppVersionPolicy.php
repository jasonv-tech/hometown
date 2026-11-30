<?php

declare(strict_types=1);

namespace App\Models\Store;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * The oldest app version a platform still serves, the newest one, and what an outdated app reads.
 *
 * @property string $platform
 * @property string $min_supported
 * @property string $latest
 * @property Carbon|null $grace_until
 * @property bool $enforce_missing_header
 * @property array<string, string> $message by locale
 * @property string $store_url
 */
class AppVersionPolicy extends Model
{
    protected $fillable = ['platform', 'min_supported', 'latest', 'grace_until', 'enforce_missing_header', 'message', 'store_url'];

    /** Whether $version is older than what the platform still serves, past any grace. */
    public function refuses(string $version): bool
    {
        return version_compare($version, $this->min_supported, '<') && ($this->grace_until === null || $this->grace_until->isPast());
    }

    public function messageIn(string $locale): string
    {
        return $this->message[$locale] ?? $this->message['en'] ?? 'Update the app to keep using it.';
    }

    #[Override]
    protected function casts(): array
    {
        return ['grace_until' => 'datetime', 'enforce_missing_header' => 'boolean', 'message' => 'array'];
    }
}
