<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Auth\UserTwoFactor;
use App\Models\User;
use App\Support\LaravelClock;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;
use OTPHP\TOTP;

/**
 * Authenticator-app codes (RFC 6238, 30 seconds, six digits). A code is good for the step before and
 * after the current one, so a clock a little off still works, and a step that already signed someone
 * in is refused, so a code read over a shoulder cannot be used twice.
 */
final class TwoFactorService
{
    public const int RECOVERY_CODES = 8;

    /** 160 bits, the size RFC 4226 recommends: 32 characters someone can still type into an app. */
    private const int SECRET_BYTES = 20;

    /** Steps on each side of now that still accept a code. */
    private const int WINDOW = 1;

    /**
     * A new secret for the user, unconfirmed until confirm() gets a code from it.
     *
     * @return array{secret: non-empty-string, uri: string, qr_svg: string}
     */
    public function begin(User $user): array
    {
        $label = (string) $user->email;
        $issuer = (string) config('auth.two_factor.issuer');
        $totp = TOTP::generate(new LaravelClock, self::SECRET_BYTES)
            ->withLabel($label !== '' ? $label : 'account '.$user->id)
            ->withIssuer($issuer !== '' ? $issuer : 'Hometown Workforce');

        UserTwoFactor::query()->updateOrCreate(['user_id' => $user->id], [
            'secret_encrypted' => $totp->getSecret(),
            'confirmed_at' => null,
            'recovery_codes_hashed' => [],
            'last_used_at' => null,
            'last_used_step' => null,
        ]);
        $user->unsetRelation('twoFactor');

        $uri = $totp->getProvisioningUri();

        return ['secret' => $totp->getSecret(), 'uri' => $uri, 'qr_svg' => $this->qr($uri)];
    }

    /**
     * Turns two-factor on with the first code from the app, and hands out the recovery codes once.
     *
     * @return list<string>|null the recovery codes, or null when the code is wrong
     */
    public function confirm(User $user, string $code): ?array
    {
        $row = $user->twoFactor;
        if ($row === null || $row->confirmed_at !== null || ! $this->acceptCode($row, $code)) {
            return null;
        }

        $codes = $this->newRecoveryCodes($row);
        $row->forceFill(['confirmed_at' => now()])->save();

        return $codes;
    }

    /** A sign-in or a sensitive change: a code from the app or one unused recovery code. */
    public function verify(User $user, string $code): bool
    {
        $row = $user->twoFactor;
        if ($row === null || $row->confirmed_at === null) {
            return false;
        }

        $code = trim($code);

        // Locked, so two requests with the same code or recovery code cannot both get in.
        return DB::transaction(function () use ($row, $code): bool {
            $locked = UserTwoFactor::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();

            return preg_match('/^\d{6}$/', $code) === 1 ? $this->acceptCode($locked, $code) : $this->spendRecoveryCode($locked, $code);
        });
    }

    /** @return list<string> */
    public function regenerateRecoveryCodes(User $user): array
    {
        $row = $user->twoFactor ?? throw new LogicException('Two-factor is not set up.');

        return $this->newRecoveryCodes($row);
    }

    public function disable(User $user): void
    {
        $user->twoFactor?->delete();
        $user->unsetRelation('twoFactor');
    }

    /** The 30-second step a moment falls in. */
    public static function step(int $timestamp): int
    {
        return intdiv($timestamp, 30);
    }

    private function acceptCode(UserTwoFactor $row, string $code): bool
    {
        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return false;
        }

        $secret = $row->secret_encrypted;
        if ($secret === '') {
            return false;
        }

        $totp = TOTP::createFromSecret($secret, new LaravelClock);
        $now = now()->getTimestamp();
        for ($offset = -self::WINDOW; $offset <= self::WINDOW; $offset++) {
            $at = max(0, $now + ($offset * 30));
            $step = self::step($at);
            if ($step <= (int) $row->last_used_step || ! hash_equals($totp->at($at), $code)) {
                continue;
            }

            $row->forceFill(['last_used_step' => $step, 'last_used_at' => now()])->save();

            return true;
        }

        return false;
    }

    private function spendRecoveryCode(UserTwoFactor $row, string $code): bool
    {
        $normalized = strtolower(str_replace([' ', '-'], '', $code));
        $hashes = $row->recovery_codes_hashed;
        foreach ($hashes as $index => $hash) {
            if (Hash::check($normalized, $hash)) {
                unset($hashes[$index]);
                $row->forceFill(['recovery_codes_hashed' => array_values($hashes), 'last_used_at' => now()])->save();

                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function newRecoveryCodes(UserTwoFactor $row): array
    {
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODES; $i++) {
            $codes[] = strtolower(Str::random(5).'-'.Str::random(5));
        }

        $hashes = array_map(static fn (string $code): string => Hash::make(str_replace('-', '', $code)), $codes);
        $row->forceFill(['recovery_codes_hashed' => $hashes])->save();

        return $codes;
    }

    private function qr(string $uri): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd));

        return $writer->writeString($uri);
    }
}
