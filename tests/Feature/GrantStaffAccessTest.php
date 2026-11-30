<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Helpers are often recruited before they sign up, so access is granted by command whether or not the person has
 * registered; the admin panel's user list filters to role='user' and cannot show staff.
 */
final class GrantStaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_promotes_someone_who_already_registered(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'sam.sales@example.com',
            'role' => 'user',
        ]);

        $this->command('staff:grant sam.sales@example.com')->assertSuccessful();

        $this->assertSame('sales_rep', $user->refresh()->role);
        // Nothing to set up: they already have a password.
        Mail::assertNothingOutgoing();
    }

    public function test_it_creates_an_account_for_someone_who_has_not(): void
    {
        Mail::fake();

        $this->command('staff:grant newrep@example.com --name=Arrion')
            ->assertSuccessful();

        $user = User::where('email', 'newrep@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('sales_rep', $user->role);
        $this->assertSame('Arrion', $user->first_name);
        $this->assertTrue($user->isAdmin(), 'sales_rep must reach the back office');
    }

    public function test_a_new_account_gets_a_password_nobody_handed_them(): void
    {
        Mail::fake();

        $this->command('staff:grant newrep@example.com')->assertSuccessful();

        $user = User::where('email', 'newrep@example.com')->first();
        // The point: no shared secret exists. An invented, emailed password would be a standing back door.
        foreach (['password', 'welcome', 'changeme', '123456', 'newrep@example.com'] as $guess) {
            $this->assertFalse(
                password_verify($guess, (string) ($user?->password)),
                "a guessable password was set: {$guess}",
            );
        }

        $this->assertDatabaseHas('password_reset_codes', ['email' => 'newrep@example.com']);
    }

    public function test_it_refuses_a_role_that_is_not_back_office(): void
    {
        $this->command('staff:grant someone@example.com --role=owner')->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'someone@example.com']);
    }

    public function test_it_refuses_a_malformed_address(): void
    {
        $this->command('staff:grant not-an-email')->assertFailed();
    }

    public function test_the_email_is_normalised_so_case_cannot_duplicate(): void
    {
        Mail::fake();
        // Typed with a capital, the address still finds the same account.
        $user = User::factory()->create([
            'email' => 'casey.helper@example.test',
            'role' => 'user',
        ]);

        $this->command('staff:grant Casey.Helper@example.test')->assertSuccessful();

        $this->assertSame('sales_rep', $user->refresh()->role);
        $this->assertSame(1, User::where('email', 'casey.helper@example.test')->count());
    }
}
