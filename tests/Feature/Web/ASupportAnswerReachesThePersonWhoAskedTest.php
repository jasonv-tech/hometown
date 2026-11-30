<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\SupportAnswerMail;
use App\Mail\SupportMessageReplyMail;
use App\Mail\SupportTicketCreatedMail;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * Support promises an answer on the page and by email, so a reply from the team is emailed to the person who asked,
 * not to the team itself.
 */
final class ASupportAnswerReachesThePersonWhoAskedTest extends TestCase
{
    use RefreshDatabase;

    private User $maria;

    private SupportTicket $ticket;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['mail.admin_recipients' => ['team@example.test']]);
        $this->maria = User::factory()->create(['first_name' => 'Maria', 'email' => 'maria@example.test']);
        $this->ticket = SupportTicket::create(['user_id' => $this->maria->id, 'subject' => 'Can I list two trades?', 'message' => 'Fences and decks.', 'priority' => 'medium', 'status' => 'open']);
    }

    public function test_the_teams_answer_is_emailed_to_the_person_who_asked(): void
    {
        $agent = User::factory()->create(['role' => 'support']);

        $this->actingAs($agent)->post("/dashboard/v2/support/{$this->ticket->id}/reply", ['message' => 'Yes. Add both in Services on your profile.'])
            ->assertRedirect();

        Mail::assertQueued(SupportAnswerMail::class, fn (SupportAnswerMail $mail): bool => $mail->hasTo('maria@example.test')
            && $mail->envelope()->subject === 'We answered your request: Can I list two trades?'
            && str_contains($mail->render(), 'Yes. Add both in Services on your profile.')
            && str_contains($mail->render(), url('/portal/support')));
        Mail::assertNotQueued(SupportMessageReplyMail::class);
    }

    public function test_the_customers_message_goes_to_the_team(): void
    {
        SupportMessage::create(['ticket_id' => $this->ticket->id, 'user_id' => $this->maria->id, 'message' => 'Thanks, one more question.', 'is_from_support' => false]);

        $name = "Maria {$this->maria->last_name}";
        Mail::assertQueued(SupportMessageReplyMail::class, fn (SupportMessageReplyMail $mail): bool => $mail->hasTo('team@example.test')
            && $mail->envelope()->subject === "Ticket #{$this->ticket->id}: {$name} wrote back"
            // The email read a `name` users do not have, and said "N/A".
            && str_contains($mail->render(), "{$name} wrote back on ticket #{$this->ticket->id}")
            && ! str_contains($mail->render(), 'N/A'));
        Mail::assertNotQueued(SupportAnswerMail::class);

        $created = new SupportTicketCreatedMail($this->ticket);
        $this->assertSame("Ticket #{$this->ticket->id} from {$name}: Can I list two trades?", $created->envelope()->subject);
        $this->assertStringContainsString("{$name} opened ticket #{$this->ticket->id}", $created->render());
        $this->assertStringNotContainsString('N/A', $created->render());
        // An email to the team says so at its foot, not "you have an account" as a customer's does.
        $this->assertStringContainsString('Sent to the Hometown Workforce team when someone writes to support.', $created->render());
        $this->assertStringNotContainsString('because you have an account', $created->render());
    }
}
