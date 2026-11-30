<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Support\Typed;
use Exception;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Override;

class GoogleCalendarToken extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'access_token',
        'refresh_token',
        'calendar_id',
        'token_expires_at',
        'is_active',
        'connected_via_login',
        'last_sync_at',
        'sync_token',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    /**
     * Check if the token has expired.
     */
    public function isExpired(): bool
    {
        return $this->token_expires_at?->isPast() ?? true;
    }

    /**
     * Check if the token needs to be refreshed (expires in less than 5 minutes).
     */
    public function needsRefresh(): bool
    {
        if ($this->token_expires_at === null) {
            return true;
        }

        return $this->token_expires_at->subMinutes(5)->isPast();
    }

    /**
     * Check if this token needs synchronization.
     */
    public function needsSync(int $minutesThreshold = 15): bool
    {
        if (($this->last_sync_at === null)) {
            return true;
        }

        return $this->last_sync_at->addMinutes($minutesThreshold)->isPast();
    }

    /** @return Attribute<string|null, string|null> */
    protected function accessToken(): Attribute
    {
        return $this->storedEncrypted('access_token');
    }

    /** @return Attribute<string|null, string|null> */
    protected function refreshToken(): Attribute
    {
        return $this->storedEncrypted('refresh_token');
    }

    /**
     * A token column stored encrypted and read in clear; one that no longer decrypts reads as null.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function storedEncrypted(string $column): Attribute
    {
        return Attribute::make(get: static function (mixed $value): ?string {
            if ((($value ?? '') === '')) {
                return null;
            }

            try {
                $plain = decrypt(Typed::string($value));

                return is_string($plain) ? $plain : null;
            } catch (Exception) {
                return null;
            }
        }, set: static fn (?string $value): array => [$column => $value !== null && $value !== '' ? encrypt($value) : null]);
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Tokens not synced in the last few minutes, or never.
     *
     * @param  Builder<static>  $query
     */
    protected function scopeNeedsSync(Builder $query, int $minutesThreshold = 15): void
    {
        $query->where(function (\Illuminate\Contracts\Database\Query\Builder $q) use ($minutesThreshold): void {
            $q->whereNull('last_sync_at')
                ->orWhere('last_sync_at', '<', now()->subMinutes($minutesThreshold));
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'token_expires_at' => 'datetime',
            'last_sync_at' => 'datetime',
            'is_active' => 'boolean',
            'connected_via_login' => 'boolean',
        ];
    }
}
