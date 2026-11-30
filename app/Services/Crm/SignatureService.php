<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Models\Quote;
use App\Models\QuoteSignature;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * The only place that knows signatures are PNG files on the private disk.
 */
class SignatureService
{
    private const string DISK = 'local';

    public function persist(Quote $quote, string $base64Image, string $signedByName, ?string $signedByEmail = null, ?string $ip = null, ?string $ua = null): QuoteSignature
    {
        $imageData = base64_decode(
            (preg_replace('#^data:image/\w+;base64,#i', '', $base64Image) ?? ''), true
        );
        if ($imageData === false) {
            throw new InvalidArgumentException('The signature is not a base64 image.');
        }

        // Named at random: two identical signatures in the same second shared
        // a file, and removing one after a failed approval removed both.
        $hash = hash('sha256', $imageData);
        $path = 'signatures/'.Str::random(40).'.png';

        Storage::disk(self::DISK)->put($path, $imageData);

        try {
            return QuoteSignature::create([
                'quote_id' => $quote->id,
                'signed_by_name' => $signedByName,
                'signed_by_email' => $signedByEmail,
                'signed_at' => now(),
                'signed_ip' => $ip,
                'signed_user_agent' => $ua === null ? null : mb_substr($ua, 0, 255),
                'image_path' => $path,
                'hash' => $hash,
            ]);
        } catch (Throwable $throwable) {
            Storage::disk(self::DISK)->delete($path);

            throw $throwable;
        }
    }

    public function dataUri(QuoteSignature $signature): ?string
    {
        $png = $signature->image_path === null ? null : Storage::disk(self::DISK)->get($signature->image_path);

        return $png === null ? null : 'data:image/png;base64,'.base64_encode($png);
    }

    public function discard(QuoteSignature $signature): void
    {
        if ($signature->image_path !== null) {
            Storage::disk(self::DISK)->delete($signature->image_path);
        }
    }
}
