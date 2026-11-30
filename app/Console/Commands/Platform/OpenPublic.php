<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Models\Platform\ApiPublicOpening;
use App\Services\Platform\PublicOpening;
use Illuminate\Console\Command;

/** Opens the Estimate API to anyone: self-signup on, no IP allowlist for live keys. Only after the load test. */
final class OpenPublic extends Command
{
    protected $signature = 'platform:open-public {--undo : Go back to the private beta} {--force : Do not ask to confirm}';

    protected $description = 'Open the Estimate API to anyone, or go back to the private beta';

    public function handle(PublicOpening $opening): int
    {
        $current = $opening->current();
        if ($this->option('undo')) {
            return $this->close($current);
        }

        if ($current instanceof ApiPublicOpening) {
            $this->info("The API has been open since {$current->opened_at->toDateTimeString()}, opened by {$current->opened_by}.");

            return self::SUCCESS;
        }

        $report = (string) config('platform.opening.load_test_report');
        if (! is_file(base_path($report))) {
            $this->error("The load test report is missing ({$report}). Run k6 before opening.");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Anyone will be able to open an account and make live keys without an IP allowlist. Open now?')) {
            return self::FAILURE;
        }

        ApiPublicOpening::query()->create(['opened_at' => now(), 'opened_by' => $this->operator()]);
        $this->info('The API is open: self-signup is on and live keys no longer need an IP allowlist.');

        return self::SUCCESS;
    }

    private function close(?ApiPublicOpening $current): int
    {
        if (! $current instanceof ApiPublicOpening) {
            $this->info('The API is in its private beta already.');

            return self::SUCCESS;
        }

        $current->update(['closed_at' => now(), 'closed_by' => $this->operator()]);
        $this->info('Back to the private beta: self-signup follows PLATFORM_SELF_SIGNUP and live keys need an IP allowlist again.');

        return self::SUCCESS;
    }

    private function operator(): string
    {
        foreach (['SUDO_USER', 'USER'] as $variable) {
            $user = getenv($variable);
            if (is_string($user) && $user !== '') {
                return 'cli:'.$user;
            }
        }

        return 'cli:unknown';
    }
}
