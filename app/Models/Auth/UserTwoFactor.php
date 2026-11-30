<?php

declare(strict_types=1);

namespace App\Models\Auth;

use App\Models\Concerns\BelongsToUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * A user's authenticator app. Unconfirmed until the first code; the secret is encrypted because the
 * code is computed from it, and recovery codes are kept only as hashes.
 *
 * @property string $secret_encrypted
 * @property list<string> $recovery_codes_hashed
 * @property Carbon|null $confirmed_at
 * @property int|null $last_used_step
 */
class UserTwoFactor extends Model
{
    use BelongsToUser;

    protected $table = 'user_two_factor';

    protected $fillable = ['user_id', 'secret_encrypted', 'confirmed_at', 'recovery_codes_hashed', 'last_used_at', 'last_used_step'];

    protected $hidden = ['secret_encrypted', 'recovery_codes_hashed'];

    #[Override]
    protected function casts(): array
    {
        return [
            'secret_encrypted' => 'encrypted',
            'recovery_codes_hashed' => 'array',
            'confirmed_at' => 'datetime',
            'last_used_at' => 'datetime',
            'last_used_step' => 'integer',
        ];
    }
}
