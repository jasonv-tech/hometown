<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\DeviceToken;
use App\Models\User;
use App\Support\Typed;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Override;
use Tests\TestCase;

final class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private const string KID = 'test-key-1';

    private static ?string $privateKey = null;

    /** @var array<string, string>|null */
    private static ?array $jwk = null;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        if (self::$privateKey === null) {
            $res = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ]);
            $this->assertNotFalse($res);
            openssl_pkey_export($res, $pem);
            self::$privateKey = Typed::string($pem);
            $details = openssl_pkey_get_details($res);
            self::$jwk = [
                'kty' => 'RSA',
                'kid' => self::KID,
                'use' => 'sig',
                'alg' => 'RS256',
                'n' => $this->b64url(Typed::string(data_get($details, 'rsa.n'))),
                'e' => $this->b64url(Typed::string(data_get($details, 'rsa.e'))),
            ];
        }

        Cache::flush();
        Http::fake([
            'appleid.apple.com/auth/keys' => Http::response(['keys' => [self::$jwk]]),
        ]);
        config(['services.apple.client_ids' => ['com.hometown.wfskills']]);
    }

    public function test_user_initiated_deletion_anonymizes_identity_and_cleans_tokens(): void
    {
        $user = $this->makeIdentifiedUser(['email' => 'real.person@example.test']);
        $user->createToken('mobile');
        DeviceToken::create([
            'user_id' => $user->id,
            'fcm_token' => 'fcm-token-abc',
            'platform' => 'android',
        ]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/user/account')
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'deleted+'.$user->id.'@hometown.local',
            'phone' => null,
            'google_id' => null,
            'apple_sub' => null,
            'first_name' => 'Deleted',
            'last_name' => 'user',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'real.person@example.test']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseMissing('device_tokens', ['user_id' => $user->id]);
    }

    public function test_original_email_can_re_register_after_deletion(): void
    {
        $user = $this->makeIdentifiedUser(['email' => 'comeback@example.test']);

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/user/account')
            ->assertOk();

        $response = $this->postJson('/api/register', [
            'first_name' => 'Come',
            'last_name' => 'Back',
            'email' => 'comeback@example.test',
            'password' => 'password123',
            'phone' => '+15559876543',
        ]);

        $response->assertSuccessful();
        $this->assertDatabaseHas('users', [
            'email' => 'comeback@example.test',
            'deleted_at' => null,
        ]);
    }

    public function test_apple_webhook_account_delete_anonymizes_and_replay_is_noop(): void
    {
        $user = $this->makeIdentifiedUser([
            'email' => 'apple.user@example.test',
            'apple_sub' => 'sub-del-1',
        ]);

        $token = $this->signedAppleToken([
            'type' => 'account-delete',
            'sub' => 'sub-del-1',
            'email' => 'apple.user@example.test',
        ]);

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'deleted+'.$user->id.'@hometown.local',
            'phone' => null,
            'google_id' => null,
            'apple_sub' => null,
        ]);

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();
        $this->assertSame(1, User::withTrashed()->count());
    }

    public function test_apple_consent_revoked_anonymizes_like_account_delete(): void
    {
        $user = $this->makeIdentifiedUser(['apple_sub' => 'sub-consent-1']);

        $token = $this->signedAppleToken([
            'type' => 'consent-revoked',
            'sub' => 'sub-consent-1',
            'email' => $user->email,
        ]);

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'deleted+'.$user->id.'@hometown.local',
            'apple_sub' => null,
        ]);
    }

    public function test_deleting_two_users_never_collides_on_anonymized_email(): void
    {
        $first = $this->makeIdentifiedUser();
        $second = $this->makeIdentifiedUser();

        $this->actingAs($first, 'sanctum')->deleteJson('/api/user/account')->assertOk();
        $this->actingAs($second, 'sanctum')->deleteJson('/api/user/account')->assertOk();

        $this->assertDatabaseHas('users', ['id' => $first->id, 'email' => 'deleted+'.$first->id.'@hometown.local']);
        $this->assertDatabaseHas('users', ['id' => $second->id, 'email' => 'deleted+'.$second->id.'@hometown.local']);
    }

    private function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    /**
     * @param  array<string, string>|array<string, mixed>  $event
     */
    private function signedAppleToken(array $event): string
    {
        $payload = [
            'iss' => 'https://appleid.apple.com',
            'aud' => 'com.hometown.wfskills',
            'iat' => time(),
            'exp' => time() + 600,
            'events' => json_encode($event),
        ];

        return JWT::encode($payload, (string) self::$privateKey, 'RS256', self::KID);
    }

    /**
     * @param  array<string, string>  $attrs
     */
    private function makeIdentifiedUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'phone' => '+15551234567',
            'google_id' => 'google-'.uniqid(),
            'apple_sub' => 'apple-'.uniqid(),
        ], $attrs));
    }
}
