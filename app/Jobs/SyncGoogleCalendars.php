<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\GoogleCalendarTokenExpiredException;
use App\Models\GoogleCalendarToken;
use App\Services\GoogleCalendarService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

class SyncGoogleCalendars implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 60;

    public function handle(GoogleCalendarService $service): void
    {
        $tokens = GoogleCalendarToken::query()
            ->active()
            ->needsSync(15)
            ->with('user')
            ->get();

        Log::info('[SyncGoogleCalendars] Starting sync', [
            'tokens_to_sync' => $tokens->count(),
        ]);

        foreach ($tokens as $token) {
            try {
                if ($token->user !== null) {
                    $service->syncUserEvents($token->user);
                }

                Log::debug('[SyncGoogleCalendars] User synced', [
                    'user_id' => $token->user_id,
                ]);
            } catch (GoogleCalendarTokenExpiredException) {
                Log::info('[SyncGoogleCalendars] Token expired, marked as inactive', [
                    'user_id' => $token->user_id,
                ]);
                // Token already marked as inactive by the service
            } catch (Exception $e) {
                Log::error('[SyncGoogleCalendars] Sync failed for user', [
                    'user_id' => $token->user_id,
                    'error' => $e->getMessage(),
                ]);
            }

            // Small delay to avoid rate limiting
            // 0.5 seconds
            Sleep::usleep(500000);
        }

        Log::info('[SyncGoogleCalendars] Sync completed');
    }
}
