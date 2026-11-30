<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Override;
use Tests\TestCase;

/**
 * A customer who forgot the password they set when a pro invited them resets it. The last page said " Password
 * Updated!" and sent them to https://wfskills.com, the marketing home, from any server; the first page told anyone
 * whether an account used an email.
 */
final class APasswordResetLeadsBackToSignInTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withoutVite();
    }

    public function test_asking_for_a_link_says_the_same_for_any_email(): void
    {
        User::create([
            'first_name' => 'Rosa', 'last_name' => 'Delgado', 'email' => 'rosa@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);

        $known = $this->from('/reset-password')->post('/reset-password/send', ['email' => 'rosa@example.test']);
        $unknown = $this->from('/reset-password')->post('/reset-password/send', ['email' => 'nobody@example.test']);

        $known->assertRedirect('/reset-password')->assertSessionHasNoErrors();
        $unknown->assertRedirect('/reset-password')->assertSessionHasNoErrors();
        $this->assertSame($this->flashed($known, 'status'), $this->flashed($unknown, 'status'));
        $this->assertStringContainsString('It works for 60 minutes.', Typed::string($this->flashed($known, 'status')));
    }

    public function test_a_new_password_leads_to_sign_in(): void
    {
        $user = User::create([
            'first_name' => 'Rosa', 'last_name' => 'Delgado', 'email' => 'rosa@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);

        $page = $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => 'rosa@example.test',
            'password' => 'rosas own new password', 'password_confirmation' => 'rosas own new password',
        ]);

        $page->assertOk()->assertSee('Password updated')->assertSeeHtml('href="'.route('web.login').'"')->assertDontSeeHtml('https://wfskills.com')
            ->assertDontSee('🎉');
    }

    /** "This password reset token is invalid." read like the customer's mistake. */
    public function test_a_used_link_says_so_before_anything_is_typed(): void
    {
        $user = User::create([
            'first_name' => 'Rosa', 'last_name' => 'Delgado', 'email' => 'rosa@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email=rosa%40example.test')->assertOk()->assertSee('Set a new password');
        $this->get('/reset-password/not-the-token?email=rosa%40example.test')->assertOk()->assertSee('This link no longer works')->assertDontSeeHtml('name="password"');
        // An email with no account reads the same.
        $this->get('/reset-password/'.$token.'?email=nobody%40example.test')->assertOk()->assertSee('This link no longer works');
    }

    public function test_the_form_explains_itself_in_plain_words(): void
    {
        $user = User::create([
            'first_name' => 'Rosa', 'last_name' => 'Delgado', 'email' => 'rosa@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $page = '/reset-password/'.Password::createToken($user).'?email=rosa%40example.test';

        $this->from($page)->post('/reset-password', [
            'token' => 'not-the-token', 'email' => 'rosa@example.test',
            'password' => 'rosas own new password', 'password_confirmation' => 'something else entirely',
        ])->assertSessionHasErrors(['password' => "The two passwords don't match."]);

        $this->from($page)->post('/reset-password', [
            'token' => 'not-the-token', 'email' => 'rosa@example.test',
            'password' => 'rosas own new password', 'password_confirmation' => 'rosas own new password',
        ])->assertSessionHasErrors(['email' => 'This link expired or was already used. Ask for a new one below.']);
    }

    public function test_the_email_says_how_long_the_link_works(): void
    {
        $html = new ResetPasswordMail('https://example.test/reset-password/abc')->render();

        $this->assertStringContainsString('The button works for 60 minutes.', $html);
        $this->assertStringNotContainsString('—', strip_tags($html));
    }
}
