<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ContractorVerificationDocument;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class RelocateVerificationDocuments extends Command
{
    protected $signature = 'verification:relocate-documents {--dry-run : List what would move without touching any file}';

    protected $description = 'Move contractor verification documents from the public disk to the private local disk';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $public = Storage::disk('public');
        $local = Storage::disk('local');
        $counts = ['moved' => 0, 'deduplicated' => 0, 'failed' => 0];
        foreach (array_map(Typed::string(...), $public->allFiles('verification')) as $path) {
            $counts[$this->relocate($path, $dryRun)]++;
        }

        $missing = ContractorVerificationDocument::query()
            ->pluck('file_path')
            ->filter(static fn (mixed $path): bool => ! $local->exists(Typed::string($path)) && ! $public->exists(Typed::string($path)))
            ->count();

        $prefix = $dryRun ? '[dry-run] ' : '';
        $this->info("{$prefix}moved={$counts['moved']} deduplicated={$counts['deduplicated']} failed={$counts['failed']} missing_from_both_disks={$missing}");

        return $counts['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * One file off the public disk: a copy the private disk already has is deleted, any other is moved.
     *
     * @return 'moved'|'deduplicated'|'failed'
     */
    private function relocate(string $path, bool $dryRun): string
    {
        $public = Storage::disk('public');
        $local = Storage::disk('local');
        if ($local->exists($path)) {
            if ($dryRun) {
                $this->line("[dry-run] would delete duplicate public/{$path}");
            } else {
                $public->delete($path);
            }

            return 'deduplicated';
        }

        if ($dryRun) {
            $this->line("[dry-run] would move public/{$path} -> local/{$path}");

            return 'moved';
        }

        $stream = $public->readStream($path);
        if ($stream === null || $local->writeStream($path, $stream) === false) {
            $this->error("Failed to move {$path}");

            return 'failed';
        }

        if (is_resource($stream)) {
            fclose($stream);
        }

        $public->delete($path);

        return 'moved';
    }
}
