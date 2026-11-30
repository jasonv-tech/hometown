<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class EmailVerificationCode extends Model
{
    use BelongsToUser;

    /** Wrong codes an emailed code takes before it stops working. */
    public const int WRONG_CODES_ALLOWED = 5;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'code',
        'token',
        'expires_at',
        'created_at',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public static function generateForUser(User $user): self
    {
        // Delete any existing codes for this user
        self::where('user_id', $user->id)->delete();

        return self::create([
            'user_id' => $user->id,
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'token' => bin2hex(random_bytes(32)),
            'expires_at' => now()->addHours(24),
            'created_at' => now(),
        ]);
    }

    /**
     * The user's current code, if $code matches it. Every try takes one of the code's five turns before it is compared,
     * in one statement, so a burst of tries at once gets no more; when they run out the code is gone and guessing needs
     * a new email. More in docs/internal/audit/EmailVerificationCode.md.
     */
    public static function matching(User $user, string $code): ?self
    {
        $current = self::where('user_id', $user->id)->latest('id')->first();
        if ($current === null) {
            return null;
        }

        $turn = self::whereKey($current->id)->where('failed_attempts', '<', self::WRONG_CODES_ALLOWED)->increment('failed_attempts');
        if ($turn === 0) {
            $current->delete();

            return null;
        }

        if (hash_equals((string) $current->code, $code)) {
            return $current;
        }

        if ($current->fresh()?->failed_attempts >= self::WRONG_CODES_ALLOWED) {
            $current->delete();
        }

        return null;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
            'failed_attempts' => 'integer',
        ];
    }
}
