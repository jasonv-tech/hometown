<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\User;
use App\Support\Typed;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Override;
use Tests\TestCase;

final class AppleWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const string KID = 'test-key-1';

    private static ?string $privateKey = null;

    /** @var array<string, string>|null */
    private static ?array $jwk = null;

    private int $seq = 0;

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

    public function test_account_delete_with_real_apple_format_deletes_user_by_sub(): void
    {
        $user = $this->makeUser(['apple_sub' => 'sub-123']);

        $token = $this->signedToken($this->appleEvents([
            'type' => 'account-delete',
            'sub' => 'sub-123',
            'email' => 'private-relay@privaterelay.appleid.com',
        ]));

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_foreign_audience_is_rejected(): void
    {
        $user = $this->makeUser(['apple_sub' => 'sub-123']);

        $token = $this->signedToken(array_merge(
            $this->appleEvents(['type' => 'account-delete', 'sub' => 'sub-123', 'email' => $user->email]),
            ['aud' => 'com.other.developer.app'],
        ));

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertStatus(400);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
    }

    public function test_bad_issuer_is_rejected(): void
    {
        $user = $this->makeUser(['apple_sub' => 'sub-123']);

        $token = $this->signedToken(array_merge(
            $this->appleEvents(['type' => 'account-delete', 'sub' => 'sub-123', 'email' => $user->email]),
            ['iss' => 'https://evil.example.com'],
        ));

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertStatus(400);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $user = $this->makeUser(['apple_sub' => 'sub-123']);

        $otherRes = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($otherRes);
        openssl_pkey_export($otherRes, $otherKey);

        $token = $this->signedToken(
            $this->appleEvents(['type' => 'account-delete', 'sub' => 'sub-123', 'email' => $user->email]),
            Typed::stringOrNull($otherKey),
        );

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertStatus(400);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
    }

    public function test_deletion_resolves_by_sub_and_never_deletes_mismatched_sub(): void
    {
        $target = $this->makeUser(['apple_sub' => 'sub-target', 'email' => 'target@example.test']);
        $bystander = $this->makeUser(['apple_sub' => 'sub-other', 'email' => 'shared@example.test']);

        $token = $this->signedToken($this->appleEvents([
            'type' => 'account-delete',
            'sub' => 'sub-target',
            'email' => 'shared@example.test',
        ]));

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();
        $this->assertSoftDeleted('users', ['id' => $target->id]);
        $this->assertDatabaseHas('users', ['id' => $bystander->id, 'deleted_at' => null]);
    }

    public function test_email_matching_user_with_different_sub_is_not_deleted(): void
    {
        $bystander = $this->makeUser(['apple_sub' => 'sub-other', 'email' => 'shared@example.test']);

        $token = $this->signedToken($this->appleEvents([
            'type' => 'account-delete',
            'sub' => 'sub-unknown',
            'email' => 'shared@example.test',
        ]));

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $bystander->id, 'deleted_at' => null]);
    }

    public function test_legacy_fallback_deletes_user_by_email_when_sub_is_null(): void
    {
        $legacy = $this->makeUser(['email' => 'legacy@example.test']);

        $token = $this->signedToken($this->appleEvents([
            'type' => 'account-delete',
            'sub' => 'sub-legacy',
            'email' => 'legacy@example.test',
        ]));

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();
        $this->assertSoftDeleted('users', ['id' => $legacy->id]);
    }

    public function test_malformed_events_string_returns_400(): void
    {
        $user = $this->makeUser(['apple_sub' => 'sub-123']);

        $token = $this->signedToken(['events' => '{not-valid-json']);

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertStatus(400);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
    }

    public function test_email_disabled_and_enabled_do_not_delete(): void
    {
        $user = $this->makeUser(['apple_sub' => 'sub-123']);

        foreach (['email-disabled', 'email-enabled'] as $type) {
            $token = $this->signedToken($this->appleEvents([
                'type' => $type,
                'sub' => 'sub-123',
                'email' => $user->email,
            ]));

            $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();
        }

        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
    }

    public function test_consent_revoked_deletes_like_account_delete(): void
    {
        $user = $this->makeUser(['apple_sub' => 'sub-123']);

        $token = $this->signedToken($this->appleEvents([
            'type' => 'consent-revoked',
            'sub' => 'sub-123',
            'email' => $user->email,
        ]));

        $this->postJson('/api/webhooks/apple', ['payload' => $token])->assertOk();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_missing_payload_returns_400(): void
    {
        $this->postJson('/api/webhooks/apple', [])->assertStatus(400);
    }

    private function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    /**
     * @param  array<string, string>  $attrs
     */
    private function makeUser(array $attrs = []): User
    {
        $this->seq++;

        return User::create(array_merge([
            'first_name' => 'U',
            'last_name' => (string) $this->seq,
            'email' => 'u'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ], $attrs));
    }

    /**
     * @param  array<string, string>  $claims
     */
    private function signedToken(array $claims, ?string $key = null): string
    {
        $payload = array_merge([
            'iss' => 'https://appleid.apple.com',
            'aud' => 'com.hometown.wfskills',
            'iat' => time(),
            'exp' => time() + 600,
        ], $claims);

        return JWT::encode($payload, $key ?? (string) self::$privateKey, 'RS256', self::KID);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, string>
     */
    private function appleEvents(array $event): array
    {
        return ['events' => (string) json_encode($event)];
    }
}
