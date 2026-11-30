<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;
use Throwable;

/**
 * The list of addresses the mail server has permanently refused, and the rules for getting on and off it.
 * notifications@wfskills.com and jasonvanzant@wfskills.com are mailboxes that were never created. More in
 * docs/internal/audit/EmailSuppression.md.
 */
final class EmailSuppression
{
    private const string CACHE_KEY = 'mail:suppressed';

    /** A 5.x.x reply is the server saying stop, permanently. 4.x.x means later. */
    private const string HARD_BOUNCE = '/\b5\d{2}\b\s+5\.\d\.\d/';

    public static function has(?string $email): bool
    {
        return $email !== null && isset(self::all()[Str::lower(trim($email))]);
    }

    /**
     * True when any recipient of this send is suppressed.
     *
     * @param  iterable<string|Address>  $addresses
     */
    public static function blocks(iterable $addresses): bool
    {
        foreach ($addresses as $address) {
            $email = is_string($address) ? $address : $address->getAddress();
            if (self::has(Typed::stringOrNull($email))) {
                return true;
            }
        }

        return false;
    }

    public static function add(string $email, string $reason): void
    {
        $email = Str::lower(trim($email));
        if ($email === '') {
            return;
        }

        try {
            DB::table('suppressed_emails')->upsert(
                [[
                    'email' => $email,
                    'reason' => Str::limit($reason, 480),
                    'bounces' => 1,
                    'last_bounced_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]],
                ['email'],
                ['reason', 'last_bounced_at', 'updated_at'],
            );
            DB::table('suppressed_emails')->where('email', $email)->increment('bounces');
            Cache::forget(self::CACHE_KEY);
            Log::warning('[Mail] Address suppressed after a permanent bounce.', [
                'email' => $email,
                'reason' => $reason,
            ]);
        } catch (Throwable $throwable) {
            Log::warning('[Mail] Could not record a suppression: '.$throwable->getMessage());
        }
    }

    /**
     * The rejected address of a failed send the server refused for good; null for anything retryable. A 550 names the
     * address, as in `550 5.7.1 <notifications@wfskills.com>: Recipient address rejected`.
     */
    public static function permanentlyRejected(Throwable $e): ?string
    {
        $message = $e->getMessage();
        if ((preg_match(self::HARD_BOUNCE, $message) !== 1)) {
            return null;
        }

        if ((preg_match('/<([^<>@\s]+@[^<>@\s]+)>/', $message, $m) !== 1)) {
            return null;
        }

        return Str::lower($m[1]);
    }

    /** @return array<string, bool> */
    private static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function (): array {
            try {
                return DB::table('suppressed_emails')
                    ->pluck('email')
                    ->mapWithKeys(fn (mixed $e): array => [Str::lower(Typed::string($e)) => true])
                    ->all();
            } catch (Throwable) {
                // Before the migration runs, suppress nothing rather than
                // taking mail down.
                return [];
            }
        });
    }
}
