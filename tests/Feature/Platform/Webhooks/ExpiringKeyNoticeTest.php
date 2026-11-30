<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Mail\Platform\KeyExpiringMail;
use App\Models\Platform\ApiEvent;
use App\Services\Platform\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Two weeks before a key stops working its owner gets one email and one api_key.expiring; a rotated or revoked key, none. */
final class ExpiringKeyNoticeTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_a_key_expiring_within_two_weeks_is_noticed_once(): void
    {
        Mail::fake();
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant();
        $this->endpoint($tenant, events: ['api_key.expiring']);
        [$soon] = $this->key($tenant);
        [$later] = $this->key($tenant);
        [$revoked] = $this->key($tenant);
        [$rotated] = $this->key($tenant);
        $soon->forceFill(['expires_at' => now()->addDays(10)])->save();
        $later->forceFill(['expires_at' => now()->addDays(20)])->save();
        $revoked->forceFill(['expires_at' => now()->addDays(10), 'revoked_at' => now()])->save();
        resolve(ApiKeyService::class)->rotate($rotated);

        $this->command('platform:notify-expiring-keys')->assertSuccessful()->expectsOutput('Sent 1 expiring-key notices.');
        $this->command('platform:notify-expiring-keys')->assertSuccessful()->expectsOutput('Sent 0 expiring-key notices.');

        Mail::assertQueued(KeyExpiringMail::class, fn (KeyExpiringMail $mail): bool => $mail->key->is($soon) && $mail->hasTo($this->ownerOf($tenant)->email));
        Mail::assertQueuedCount(1);
        $this->assertSame(['api_key.expiring'], ApiEvent::query()->pluck('type')->all());
        $this->assertSame($soon->public_id, $this->deliveredAt('data.object.id'));
        $this->assertArrayNotHasKey('key_hash', $this->arr($this->deliveredAt('data.object')));
    }

    public function test_a_new_expiry_date_is_noticed_again(): void
    {
        Mail::fake();
        [$key] = $this->key($this->tenant());
        $key->forceFill(['expires_at' => now()->addDays(10)])->save();
        $this->command('platform:notify-expiring-keys');

        $key->forceFill(['expires_at' => now()->addDays(12)])->save();
        $this->command('platform:notify-expiring-keys');

        Mail::assertQueuedCount(2);
    }
}
