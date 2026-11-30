<?php

declare(strict_types=1);

namespace App\Jobs\Moderation;

use App\Models\Moderation\UserSuspension;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;

class LiftExpiredSuspensionsJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $expired = UserSuspension::query()
            ->whereNull('lifted_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', Date::now())
            ->get();

        foreach ($expired as $suspension) {
            $suspension->forceFill([
                'lifted_at' => Date::now(),
                'lifted_reason' => 'auto_expired',
            ])->save();

            Log::info('[LiftExpiredSuspensionsJob] Lifted', [
                'suspension_id' => $suspension->id,
                'user_id' => $suspension->user_id,
            ]);
        }
    }
}
