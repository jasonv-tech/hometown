<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Models\User;
use Illuminate\Support\Str;

/** The account a call is booked under: the one that already has the caller's phone, or a new one with what the rep typed. */
final readonly class RegisterGuestCallerAction
{
    public function execute(string $phoneE164, ?string $name, ?string $email = null): User
    {
        $parts = str(trim((string) $name))->split('/\s+/', 2)->all();
        $attributes = [
            'first_name' => ($parts[0] ?? '') !== '' ? $parts[0] : 'Guest',
            'last_name' => ($parts[1] ?? '') !== '' ? $parts[1] : 'Caller',
            'is_active' => true,
            'password' => bcrypt(Str::random(40)),
        ];
        $email = trim((string) $email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $attributes['email'] = $email;
        }

        $existing = User::findByPhone($phoneE164);
        if (! $existing instanceof User) {
            return User::query()->create([
                ...$attributes,
                'email' => $attributes['email'] ?? 'guest+'.preg_replace('/\D+/', '', $phoneE164).'@hometown.local',
                'phone' => $phoneE164,
            ]);
        }

        // Only gaps are filled: a later call never overwrites the name or email the person gave.
        $gaps = array_filter($attributes, static fn (string $key): bool => $key !== 'password' && in_array($existing->getAttribute($key), [null, ''], true), ARRAY_FILTER_USE_KEY);
        if ($gaps !== []) {
            $existing->fill($gaps)->save();
        }

        return $existing;
    }
}
