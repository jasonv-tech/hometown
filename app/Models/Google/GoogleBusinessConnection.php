<?php

declare(strict_types=1);

namespace App\Models\Google;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * A company's Google Business Profile, connected with the owner's consent: the location whose reviews are
 * mirrored, and the refresh token, kept encrypted.
 *
 * @property int $id
 * @property int $company_id
 * @property int $user_id
 * @property string $google_account_name
 * @property string $google_location_name
 * @property string|null $place_id
 * @property string $refresh_token_encrypted
 * @property string $scopes_granted
 * @property string $consent_text_version
 * @property string $consent_ip
 * @property Carbon $consented_at
 * @property string|null $notifications_topic
 * @property Carbon|null $revoked_at
 * @property Carbon|null $last_sync_at
 * @property string|null $last_sync_error
 */
class GoogleBusinessConnection extends Model
{
    protected $fillable = [
        'company_id', 'user_id', 'google_account_name', 'google_location_name', 'place_id', 'refresh_token_encrypted',
        'scopes_granted', 'consent_text_version', 'consent_ip', 'consented_at', 'notifications_topic', 'revoked_at', 'last_sync_at', 'last_sync_error',
    ];

    protected $hidden = ['refresh_token_encrypted'];

    /** @return HasMany<GoogleReviewMirror, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(GoogleReviewMirror::class, 'connection_id');
    }

    /** @return HasOne<GoogleRatingSnapshot, $this> */
    public function snapshot(): HasOne
    {
        return $this->hasOne(GoogleRatingSnapshot::class, 'connection_id');
    }

    #[Override]
    protected function casts(): array
    {
        return ['refresh_token_encrypted' => 'encrypted', 'consented_at' => 'datetime', 'revoked_at' => 'datetime', 'last_sync_at' => 'datetime'];
    }
}
