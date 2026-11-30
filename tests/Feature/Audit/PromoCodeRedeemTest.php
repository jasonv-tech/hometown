<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PromoCodeRedeemTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/app/promo/redeem';

    private int $seq = 0;

    public function test_valid_code_grants_free_days(): void
    {
        $user = $this->user();
        $code = $this->code(30);
        Sanctum::actingAs($user);

        $this->postJson(self::URL, ['code' => $code->code])
            ->assertOk()
            ->assertJsonPath('granted_days', 30);

        $this->assertTrue($user->refresh()->hasTier2());
        $this->assertDatabaseHas('promo_code_redemptions', [
            'promo_code_id' => $code->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_redeemed_code_shows_active_on_the_subscription_mirror(): void
    {
        // The app doesn't read hasTier2() directly, it polls /api/subscription and ORs the result with RevenueCat. This
        // is the exact contract that unlocks a promo user in the app, so assert the endpoint itself.
        $user = $this->user();
        $code = $this->code(30);
        Sanctum::actingAs($user);

        $this->postJson(self::URL, ['code' => $code->code])->assertOk();

        $this->getJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('data.tier2_active', true)
            // A Workforce grant implies Pro, so tier1 must read active too.
            ->assertJsonPath('data.tier1_active', true);
    }

    public function test_code_is_case_insensitive(): void
    {
        $user = $this->user();
        $code = $this->code(15);
        Sanctum::actingAs($user);

        $this->postJson(self::URL, ['code' => strtolower($code->code)])
            ->assertOk()
            ->assertJsonPath('granted_days', 15);
    }

    public function test_same_user_cannot_redeem_the_same_code_twice(): void
    {
        $user = $this->user();
        $code = $this->code(30);
        Sanctum::actingAs($user);

        $this->postJson(self::URL, ['code' => $code->code])->assertOk();
        $this->postJson(self::URL, ['code' => $code->code])->assertStatus(422);

        $this->assertSame(1, $code->redemptions()->count());
    }

    public function test_invalid_or_inactive_code_is_rejected(): void
    {
        $user = $this->user();
        $inactive = $this->code(30, ['is_active' => false]);
        Sanctum::actingAs($user);

        $this->postJson(self::URL, ['code' => 'NOPE'])->assertStatus(422);
        $this->postJson(self::URL, ['code' => $inactive->code])->assertStatus(422);
    }

    public function test_days_stack_on_top_of_an_existing_future_grant(): void
    {
        $user = $this->user();
        $existing = now()->addDays(10)->startOfSecond();
        $user->forceFill(['app_tier2_free_until' => $existing])->save();
        $code = $this->code(30);
        Sanctum::actingAs($user);

        $this->postJson(self::URL, ['code' => $code->code])->assertOk();

        // 10 remaining + 30 granted ≈ 40 days out, never shortened.
        $this->assertTrue(
            $user->refresh()->app_tier2_free_until?->greaterThan($existing->copy()->addDays(29)),
        );
    }

    private function user(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'P',
            'last_name' => (string) $this->seq,
            'email' => 'p'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, bool>  $extra
     */
    private function code(int $days = 30, array $extra = []): PromoCode
    {
        return PromoCode::create(array_merge([
            'code' => 'SAVE'.$this->seq.strtoupper(uniqid()),
            'free_days' => $days,
            'is_active' => true,
        ], $extra));
    }
}
