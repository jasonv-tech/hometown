<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Anomaly;

use App\Actions\Platform\PauseApiKeyAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Http\Middleware\RequireConfirmedPassword;
use App\Mail\Platform\KeyPausedMail;
use App\Models\Platform\ApiKeyEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A paused key answers 403 api_key_paused, its owner gets an email, and only the owner's password brings it back. */
final class ApiKeyPauseAndResumeTest extends TestCase
{
    use AnomalyHelpers;
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_an_anomaly_pauses_a_test_key_and_the_owner_resumes_it_with_the_password(): void
    {
        Mail::fake();
        $this->setUpPlatform();
        $owner = User::factory()->create(['password' => Hash::make('a long pass phrase')]);
        $tenant = $this->tenant(['owner_user_id' => $owner->id]);
        [$key, $secret] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->calls($key, 120, now()->subMinutes(3), status: 401);

        $this->assertSame(0, Artisan::call('platform:detect-anomalies'));

        $this->assertNotNull($key->refresh()->paused_at);
        $this->api('GET', 'me', $secret)->assertStatus(403)->assertJsonPath('code', 'api_key_paused');
        Mail::assertQueued(KeyPausedMail::class, fn (KeyPausedMail $m): bool => $m->hasTo($owner->email) && $m->reason === 'error_ratio');
        $this->assertSame(['created', 'anomaly', 'paused'], ApiKeyEvent::query()->orderBy('id')->pluck('event')->all());

        $this->actingAs($owner)->postJson("/portal/developer/keys/{$key->public_id}/resume")->assertStatus(423);
        $this->assertNotNull($key->refresh()->paused_at);
        $this->postJson('/portal/account/security/confirm-password', ['password' => 'a long pass phrase'])->assertOk();
        $this->postJson("/portal/developer/keys/{$key->public_id}/resume")->assertOk()->assertJsonPath('key.paused_at', null);

        $this->api('GET', 'me', $secret)->assertOk();
        $resumed = ApiKeyEvent::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame(['resumed', $owner->id], [$resumed->event, $resumed->actor_user_id]);
    }

    public function test_pausing_twice_sends_one_email_and_a_revoked_key_stays_revoked(): void
    {
        Mail::fake();
        [$key] = $this->key($this->tenant());

        $this->assertTrue(resolve(PauseApiKeyAction::class)($key, 'night_burst'));
        $this->assertFalse(resolve(PauseApiKeyAction::class)($key->refresh(), 'night_burst'));
        Mail::assertQueuedCount(1);

        [$revoked] = $this->key($this->tenant());
        $revoked->forceFill(['revoked_at' => now()])->save();
        $this->assertFalse(resolve(PauseApiKeyAction::class)($revoked, 'night_burst'));
    }

    public function test_someone_else_cannot_resume_the_key(): void
    {
        [$key] = $this->key($this->tenant());
        $key->forceFill(['paused_at' => CarbonImmutable::now()])->save();
        $stranger = User::factory()->create();
        $this->tenant(['owner_user_id' => $stranger->id]);

        $this->actingAs($stranger)->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()])
            ->postJson("/portal/developer/keys/{$key->public_id}/resume")->assertNotFound();
        $this->assertNotNull($key->refresh()->paused_at);
    }

    public function test_the_email_says_why_and_how_to_come_back(): void
    {
        [$key] = $this->key($this->tenant());

        $html = new KeyPausedMail($key, 'spend_velocity')->render();

        $this->assertStringContainsString('it spent credits much faster than it usually does', $html);
        $this->assertStringContainsString('api_key_paused', $html);
        $this->assertStringContainsString(route('portal.developer'), $html);
    }
}
