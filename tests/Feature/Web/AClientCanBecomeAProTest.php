<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\AdminNewContractorMail;
use App\Mail\ContractorPendingReviewMail;
use App\Models\Company;
use App\Models\OnboardingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use RuntimeException;
use Tests\TestCase;

/**
 * Since May the server asked for a business name that the "Become a pro" page never sent, so every client who pressed
 * the button read "Something went wrong". The app had its own copy of the conversion: it never told the team a pro was
 * waiting for review, and cancelling left an active company behind for the next conversion to duplicate.
 */
final class AClientCanBecomeAProTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['mail.admin_recipients' => ['team@example.test']]);
        $this->client = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    public function test_the_page_asks_for_the_name_the_server_needs(): void
    {
        $this->actingAs($this->client)->postJson('/portal/become-contractor/start')
            ->assertUnprocessable()
            ->assertJsonPath('errors.business_name.0', 'Enter your business name to start.');

        $this->actingAs($this->client)->postJson('/portal/become-contractor/start', ['business_name' => 'Lopez Tile & Grout'])
            ->assertOk()
            ->assertJsonPath('redirect', route('portal.contractor.onboarding'));

        $this->assertSame('Lopez Tile & Grout', Company::where('owner_id', $this->client->id)->value('name'));
        $this->assertSame('conversion', OnboardingProgress::where('user_id', $this->client->id)->value('onboarding_type'));
        Mail::assertQueued(ContractorPendingReviewMail::class, fn (ContractorPendingReviewMail $mail) => $mail->hasTo('maria@example.test'));
        Mail::assertQueued(AdminNewContractorMail::class, fn (AdminNewContractorMail $mail) => $mail->hasTo('team@example.test'));
    }

    public function test_the_app_tells_the_team_too(): void
    {
        $this->actingAs($this->client, 'sanctum')->postJson('/api/profile/become-contractor', ['business_name' => 'Lopez Tile & Grout'])
            ->assertOk()
            ->assertJsonPath('needsOnboarding', true);

        Mail::assertQueued(AdminNewContractorMail::class, fn (AdminNewContractorMail $mail) => $mail->hasTo('team@example.test'));
    }

    public function test_a_failure_does_not_show_the_database_error(): void
    {
        Company::creating(static fn (): never => throw new RuntimeException('SQLSTATE[23000]: Integrity constraint violation'));

        $this->actingAs($this->client)->postJson('/portal/become-contractor/start', ['business_name' => 'Lopez Tile & Grout'])
            ->assertStatus(500)
            ->assertJsonMissingPath('message')
            ->assertDontSee('SQLSTATE');
        $this->actingAs($this->client, 'sanctum')->postJson('/api/profile/become-contractor', ['business_name' => 'Lopez Tile & Grout'])
            ->assertStatus(500)
            ->assertDontSee('SQLSTATE');
    }
}
