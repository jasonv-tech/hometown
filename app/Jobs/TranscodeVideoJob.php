<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Social\PostMedia;
use App\Support\Typed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Transcodes an uploaded video to web-friendly H.264/AAC mp4 (faststart, short side capped at 720, clamped to 60s) and
 * extracts a poster thumbnail. Works for both local and s3 disks by round-tripping through temp files. Flips
 * processing_status to 'ready' on success or 'failed' on error so the UI never hangs on "encoding".
 */
class TranscodeVideoJob implements ShouldQueue
{
    use Queueable;

    public const int MAX_DURATION = 60;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public int $timeout = 360;

    public function __construct(public int $mediaId) {}

    public function handle(): void
    {
        $media = PostMedia::find($this->mediaId);
        if (($media === null) || $media->kind !== 'video' || $media->processing_status === 'ready') {
            return;
        }

        // Graceful degrade: without ffmpeg the feature should still work, just
        // un-transcoded, rather than leaving the post stuck on "encoding".
        if (! $this->binaryExists('ffmpeg') || ! $this->binaryExists('ffprobe')) {
            $media->forceFill(['processing_status' => 'ready'])->save();

            return;
        }

        $source = tempnam(sys_get_temp_dir(), 'vid_src_').'.mp4';
        $output = tempnam(sys_get_temp_dir(), 'vid_out_').'.mp4';
        $thumb = tempnam(sys_get_temp_dir(), 'vid_thumb_').'.jpg';

        try {
            $this->transcodeAndStore($media, $source, $output, $thumb);
        } catch (Throwable $throwable) {
            Log::error('[TranscodeVideoJob] transcode failed', [
                'media_id' => $this->mediaId,
                'error' => $throwable->getMessage(),
            ]);
            $media->forceFill(['processing_status' => 'failed'])->save();
        } finally {
            foreach ([$source, $output, $thumb] as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    public function failed(?Throwable $e): void
    {
        Log::error('[TranscodeVideoJob] final failure', [
            'media_id' => $this->mediaId,
            'error' => $e?->getMessage(),
        ]);

        $media = PostMedia::find($this->mediaId);
        if (($media !== null) && $media->processing_status !== 'ready') {
            $media->forceFill(['processing_status' => 'failed'])->save();
        }
    }

    /** The video cut to the web size, its thumbnail, both stored in place of the upload, and the row updated. */
    private function transcodeAndStore(PostMedia $media, string $source, string $output, string $thumb): void
    {
        file_put_contents($source, Storage::disk($media->disk)->get($media->path));

        $probe = $this->probe($source);
        $clampToMinute = $probe['duration'] !== null && $probe['duration'] > self::MAX_DURATION;

        $this->transcode($source, $output, $clampToMinute);
        $this->thumbnail($output, $thumb, $probe['duration']);

        $thumbPath = $this->thumbnailPathFor($media->path);
        Storage::disk($media->disk)->put($media->path, (string) file_get_contents($output));
        Storage::disk($media->disk)->put($thumbPath, (string) file_get_contents($thumb));

        $final = $this->probe($output);

        $media->forceFill([
            'mime_type' => 'video/mp4',
            'size' => Typed::id(filesize($output)) ?? $media->size,
            'duration_seconds' => $final['duration'] !== null ? (int) round($final['duration']) : null,
            'width' => $final['width'] ?? $media->width,
            'height' => $final['height'] ?? $media->height,
            'thumbnail_path' => $thumbPath,
            'processing_status' => 'ready',
        ])->save();
    }

    /**
     * @return array{duration: ?float, width: ?int, height: ?int}
     */
    private function probe(string $file): array
    {
        $process = new Process([
            'ffprobe', '-v', 'error',
            '-select_streams', 'v:0',
            '-show_entries', 'stream=width,height:format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=0',
            $file,
        ]);
        $process->setTimeout(60);
        $process->run();

        $values = $this->valuesOf($process->isSuccessful() ? $process->getOutput() : '');

        return [
            'duration' => isset($values['duration']) && is_numeric($values['duration']) ? (float) $values['duration'] : null,
            'width' => isset($values['width']) && is_numeric($values['width']) ? (int) $values['width'] : null,
            'height' => isset($values['height']) && is_numeric($values['height']) ? (int) $values['height'] : null,
        ];
    }

    /**
     * The key=value lines ffprobe printed.
     *
     * @return array<string, string>
     */
    private function valuesOf(string $out): array
    {
        $values = [];
        foreach (str(trim($out))->split('/\r?\n/')->all() as $line) {
            $at = strpos($line, '=');
            if ($at !== false) {
                $values[trim(substr($line, 0, $at))] = trim(substr($line, $at + 1));
            }
        }

        return $values;
    }

    private function transcode(string $in, string $out, bool $clampToMinute): void
    {
        $cmd = ['ffmpeg', '-y', '-i', $in];
        if ($clampToMinute) {
            $cmd[] = '-t';
            $cmd[] = (string) self::MAX_DURATION;
        }

        // Cap the SHORT side at 720 so both portrait and landscape clips come out ~720p, lighter files and ~2x faster
        // transcodes than 1080p.
        $cmd[] = '-vf';
        $cmd[] = "scale='if(gt(iw,ih),-2,720)':'if(gt(iw,ih),720,-2)'";
        $cmd[] = '-c:v';
        $cmd[] = 'libx264';
        $cmd[] = '-preset';
        $cmd[] = 'veryfast';
        $cmd[] = '-crf';
        $cmd[] = '24';
        $cmd[] = '-c:a';
        $cmd[] = 'aac';
        $cmd[] = '-b:a';
        $cmd[] = '128k';
        $cmd[] = '-movflags';
        $cmd[] = '+faststart';
        $cmd[] = $out;

        $this->mustRun($cmd, 300);
    }

    private function thumbnail(string $video, string $thumb, ?float $duration): void
    {
        $seek = ($duration !== null && $duration < 1.0) ? '00:00:00' : '00:00:01';

        try {
            $this->mustRun(['ffmpeg', '-y', '-ss', $seek, '-i', $video, '-vframes', '1', $thumb], 60);
        } catch (Throwable) {
            // Fall back to the very first frame if the seek point has no frame.
            $this->mustRun(['ffmpeg', '-y', '-i', $video, '-vframes', '1', $thumb], 60);
        }
    }

    /**
     * @param  string[]  $cmd
     */
    private function mustRun(array $cmd, int $timeout): void
    {
        $process = new Process($cmd);
        $process->setTimeout($timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('ffmpeg failed: '.trim($process->getErrorOutput()));
        }
    }

    private function thumbnailPathFor(string $path): string
    {
        $dir = trim(dirname($path), '.');
        $name = pathinfo($path, PATHINFO_FILENAME);
        $prefix = $dir === '' ? '' : $dir.'/';

        return $prefix.'thumbs/'.$name.'.jpg';
    }

    private function binaryExists(string $bin): bool
    {
        return (bool) trim((string) shell_exec('which '.escapeshellarg($bin)));
    }
}
