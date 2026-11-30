<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\PasswordResetCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * Six digits are a million guesses, and nothing counted them. Whoever set the password on someone else's email could
 * verify it by trying codes, and the app's password reset, with a code from rand() and six tries a minute from each IP
 * address, could take any account; it also named the emails that have one, and left the old password's sessions open.
 */
final class NoEmailedCodeCanBeGuessedTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_five_wrong_email_codes_take_the_code_away(): void
    {
        $account = $this->account();
        $code = EmailVerificationCode::generateForUser($account)->code;

        for ($i = 0; $i < 4; $i++) {
            $this->actingAs($account)->postJson('/verify-email', ['code' => $this->wrong($code)])
                ->assertStatus(422)->assertJsonPath('error', "That code isn't right. Use the code in the newest email.");
        }

        $this->actingAs($account)->postJson('/verify-email', ['code' => $this->wrong($code)])
            ->assertStatus(422)->assertJsonPath('error', 'This code no longer works. Ask for a new one.');

        $this->actingAs($account)->postJson('/verify-email', ['code' => $code])->assertStatus(422);
        $this->assertFalse($account->refresh()->hasVerifiedEmail(), 'the sixth try verified the account');
    }

    public function test_the_app_counts_them_too(): void
    {
        $account = $this->account();
        $code = EmailVerificationCode::generateForUser($account)->code;

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($account)->postJson('/api/email/verify', ['code' => $this->wrong($code)])->assertStatus(422);
        }

        $this->actingAs($account)->postJson('/api/email/verify', ['code' => $code])->assertStatus(422);
        $this->assertFalse($account->refresh()->hasVerifiedEmail());
    }

    public function test_an_account_gets_ten_wrong_codes_a_day(): void
    {
        $account = $this->account();

        for ($i = 0; $i < 10; $i++) {
            $code = EmailVerificationCode::generateForUser($account)->code;
            $this->actingAs($account)->postJson('/verify-email', ['code' => $this->wrong($code)])->assertStatus(422);
            $this->travel(2)->minutes();
        }

        $code = EmailVerificationCode::generateForUser($account)->code;
        $this->actingAs($account)->postJson('/verify-email', ['code' => $code])
            ->assertStatus(429)
            ->assertJsonPath('error', 'Too many wrong codes today. Use the button in the newest email, or try again tomorrow.');
        $this->assertFalse($account->refresh()->hasVerifiedEmail());
    }

    public function test_the_right_code_still_verifies(): void
    {
        $account = $this->account();
        $code = EmailVerificationCode::generateForUser($account)->code;

        $this->actingAs($account)->postJson('/verify-email', ['code' => $this->wrong($code)])->assertStatus(422);
        $this->actingAs($account)->postJson('/verify-email', ['code' => $code])->assertOk();

        $this->assertTrue($account->refresh()->hasVerifiedEmail());
    }

    public function test_the_app_reset_says_the_same_for_any_email(): void
    {
        $this->account();

        $known = $this->postJson('/api/password/send-code', ['email' => 'ana@example.test'])->assertOk()->json('message');
        $unknown = $this->postJson('/api/password/send-code', ['email' => 'nobody@example.test'])->assertOk()->json('message');

        $this->assertSame($known, $unknown);
        $this->assertSame(1, DB::table('password_reset_codes')->count());
        Mail::assertQueued(PasswordResetCodeMail::class, 1);
    }

    public function test_five_wrong_reset_codes_take_the_code_away(): void
    {
        $this->account();
        $this->postJson('/api/password/send-code', ['email' => 'ana@example.test'])->assertOk();
        $code = Typed::string(DB::table('password_reset_codes')->where('email', 'ana@example.test')->value('code'));

        // 422: the app shows it as written, and shows a 400 as "Connection problem".
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/password/verify-code', ['email' => 'ana@example.test', 'code' => $this->wrong($code), 'password' => 'a new long password'])
                ->assertStatus(422)->assertJsonPath('error', "That code isn't right. Use the code in the newest email.");
        }

        $this->postJson('/api/password/verify-code', ['email' => 'ana@example.test', 'code' => $this->wrong($code), 'password' => 'a new long password'])
            ->assertStatus(422)->assertJsonPath('error', 'This code no longer works. Check the email address above, then tap Send code for a new one.');

        $this->postJson('/api/password/verify-code', ['email' => 'ana@example.test', 'code' => $code, 'password' => 'a new long password'])
            ->assertStatus(422)->assertJsonPath('error', 'This code no longer works. Check the email address above, then tap Send code for a new one.');
        $this->assertTrue(Hash::check('the first password', Typed::string(User::where('email', 'ana@example.test')->value('password'))));
    }

    public function test_an_email_gets_ten_wrong_reset_codes_a_day(): void
    {
        $this->account();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/password/send-code', ['email' => 'ana@example.test'])->assertOk();
            $code = Typed::string(DB::table('password_reset_codes')->where('email', 'ana@example.test')->value('code'));
            $this->postJson('/api/password/verify-code', ['email' => 'ana@example.test', 'code' => $this->wrong($code), 'password' => 'a new long password'])->assertStatus(422);
            $this->travel(13)->minutes();
        }

        // No new code goes out that could not be used.
        $before = DB::table('password_reset_codes')->where('email', 'ana@example.test')->first();
        $this->postJson('/api/password/send-code', ['email' => 'ana@example.test'])->assertOk();
        $this->assertEquals($before, DB::table('password_reset_codes')->where('email', 'ana@example.test')->first());
        Mail::assertQueued(PasswordResetCodeMail::class, 10);

        $this->postJson('/api/password/verify-code', ['email' => 'ana@example.test', 'code' => Typed::string($before?->code), 'password' => 'a new long password'])
            ->assertStatus(422)->assertJsonPath('error', 'Too many wrong codes today. Try again tomorrow, or reset your password from the sign-in page on the website.');
        $this->assertTrue(Hash::check('the first password', Typed::string(User::where('email', 'ana@example.test')->value('password'))));
    }

    /** As on the web: whoever has the inbox takes the account back. */
    public function test_a_reset_from_the_app_takes_the_account_back(): void
    {
        $account = $this->account();
        $account->createToken('strangers phone');
        $this->postJson('/api/password/send-code', ['email' => 'ana@example.test'])->assertOk();
        $code = Typed::string(DB::table('password_reset_codes')->where('email', 'ana@example.test')->value('code'));

        $this->postJson('/api/password/verify-code', ['email' => 'ana@example.test', 'code' => $code, 'password' => 'anas own new password'])->assertOk();

        $account = $account->fresh();
        $this->assertTrue(Hash::check('anas own new password', (string) ($account?->password)));
        $this->assertInstanceOf(User::class, $account);
        $this->assertSame(0, $account->tokens()->count(), "the stranger's app is still signed in");
        $this->assertTrue($account->hasVerifiedEmail());
    }

    private function account(string $email = 'ana@example.test'): User
    {
        return User::create([
            'first_name' => 'Ana', 'last_name' => 'Ruiz', 'email' => $email,
            'password' => bcrypt('the first password'), 'is_active' => true,
        ]);
    }

    private function wrong(string $right): string
    {
        return $right === '000000' ? '111111' : '000000';
    }
}
