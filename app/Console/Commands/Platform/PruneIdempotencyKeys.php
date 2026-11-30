<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Models\Platform\IdempotencyKey;
use App\Support\Typed;
use Illuminate\Console\Command;

/** An Idempotency-Key is honoured for 24 hours; after that it is forgotten. */
final class PruneIdempotencyKeys extends Command
{
    protected $signature = 'platform:prune-idempotency-keys';

    protected $description = 'Forget Idempotency-Keys older than a day';

    public function handle(): int
    {
        $gone = Typed::int(IdempotencyKey::withoutGlobalScopes()->where('created_at', '<', now()->subHours((int) config('platform.retention.idempotency_hours')))->delete());
        $this->info("Forgot {$gone} keys.");

        return self::SUCCESS;
    }
}
