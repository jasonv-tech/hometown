<?php

declare(strict_types=1);

namespace App\Services\Platform;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * The photos of an async estimate between the request and its job, encrypted on the local disk. The job
 * takes them and they are gone; a job that never ran leaves them to platform:release-stale-holds.
 */
final class PendingPhotos
{
    private const string DIRECTORY = 'platform/pending-photos';

    /** @param list<string> $dataUrls */
    public function put(string $estimateId, array $dataUrls): void
    {
        foreach ($dataUrls as $i => $url) {
            Storage::disk('local')->put($this->path($estimateId).'/'.$i, Crypt::encryptString($url));
        }
    }

    /** @return list<string> the data URLs, in the order they were sent, deleted as they are read */
    public function take(string $estimateId): array
    {
        $disk = Storage::disk('local');
        $files = $this->strings($disk->files($this->path($estimateId)));
        natsort($files);
        $urls = [];
        foreach ($files as $file) {
            $urls[] = Crypt::decryptString((string) $disk->get($file));
        }

        $this->forget($estimateId);

        return $urls;
    }

    public function forget(string $estimateId): void
    {
        Storage::disk('local')->deleteDirectory($this->path($estimateId));
    }

    /** @return list<string> the estimates with photos waiting, by public id */
    public function waiting(): array
    {
        return array_map(basename(...), $this->strings(Storage::disk('local')->directories(self::DIRECTORY)));
    }

    /**
     * @param  array<array-key, mixed>  $paths
     * @return list<string>
     */
    private function strings(array $paths): array
    {
        return array_values(array_filter($paths, is_string(...)));
    }

    private function path(string $estimateId): string
    {
        return self::DIRECTORY.'/'.basename($estimateId);
    }
}
