<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\ContactMessageMail;
use App\Mail\ContactMessageReceivedMail;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The contact page promises a reply from a person, so a message reaches the team: the form sends the spam check's
 * signed time, a blank page is not success, and a message is not only written to the log.
 */
final class AContactMessageReachesTheTeamTest extends TestCase
{
    use RefreshDatabase;

    private const array MESSAGE = [
        'name' => 'Maria Lopez', 'email' => 'maria@example.test',
        'subject' => 'Can I list two trades?', 'message' => 'I do fences and I also stain decks. Can my page show both?',
    ];

    public function test_a_message_sent_from_the_page_reaches_the_team_and_answers_to_the_sender(): void
    {
        Mail::fake();
        config(['mail.admin_recipients' => ['team@example.test']]);
        $fields = $this->honeypotFields();
        $this->travel(5)->seconds();

        $this->postJson('/contact', [...self::MESSAGE, ...Typed::keyed($fields)])->assertOk()->assertJson(['sent' => true]);

        Mail::assertQueued(ContactMessageMail::class, fn (ContactMessageMail $mail): bool => $mail->hasTo('team@example.test')
            && $mail->hasReplyTo('maria@example.test')
            && str_contains($mail->render(), 'I do fences and I also stain decks.'));
        // Nobody signed in, so the typed address gets nothing: the form would mail anyone the text typed into it.
        Mail::assertNotQueued(ContactMessageReceivedMail::class);
        $this->assertSame(0, SupportTicket::count());
    }

    public function test_from_someone_signed_in_it_is_a_support_ticket_the_panel_counts(): void
    {
        Mail::fake();
        $maria = User::factory()->create(['email' => 'maria@example.test', 'is_active' => true]);
        $fields = $this->honeypotFields();
        $this->travel(5)->seconds();

        $this->actingAs($maria)->postJson('/contact', [...self::MESSAGE, ...Typed::keyed($fields)])->assertOk()->assertJson(['sent' => true]);

        $ticket = SupportTicket::sole();
        $this->assertSame([$maria->id, 'Can I list two trades?', 'open'], [$ticket->user_id, $ticket->subject, $ticket->status]);
        // The ticket's own email tells the team; the contact email would say it twice.
        Mail::assertNotQueued(ContactMessageMail::class);
        Mail::assertQueued(ContactMessageReceivedMail::class, fn (ContactMessageReceivedMail $mail): bool => $mail->hasTo('maria@example.test')
            && str_contains($mail->render(), 'Can I list two trades?'));
    }

    /** The page asked someone signed in for a name and an address it then ignored. */
    public function test_someone_signed_in_writes_as_their_account_without_typing_it(): void
    {
        Mail::fake();
        $maria = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test', 'is_active' => true]);
        $this->actingAs($maria);

        $sender = json_decode(html_entity_decode(
            (string) str((string) $this->get('/contact')->assertOk()->getContent())->match('/data-sender="([^"]+)"/')
        ), true);
        $this->assertSame(['name' => 'Maria Lopez', 'email' => 'maria@example.test'], $sender);

        $fields = $this->honeypotFields();
        $this->travel(5)->seconds();
        $this->postJson('/contact', ['subject' => 'Can I list two trades?', 'message' => 'I do fences and I also stain decks.', ...Typed::keyed($fields)])
            ->assertOk()->assertJson(['sent' => true]);

        $this->assertSame($maria->id, SupportTicket::sole()->user_id);
    }

    public function test_a_guest_still_says_who_they_are(): void
    {
        Mail::fake();
        $this->assertStringNotContainsString('data-sender=', (string) $this->get('/contact')->getContent());
        $fields = $this->honeypotFields();
        $this->travel(5)->seconds();

        $this->postJson('/contact', ['subject' => 'Can I list two trades?', 'message' => 'I do fences and I also stain decks.', ...Typed::keyed($fields)])
            ->assertJsonValidationErrors(['name', 'email']);
        Mail::assertNothingOutgoing();
    }

    /**
     * The form does not take the account from the address typed: nobody can open a ticket as someone else, shown in
     * their portal and to the team as theirs, and have the platform's domain mail them the text.
     */
    public function test_typing_someone_elses_address_files_nothing_as_them(): void
    {
        Mail::fake();
        config(['mail.admin_recipients' => ['team@example.test']]);
        User::factory()->create(['email' => 'maria@example.test', 'is_active' => true]);
        $fields = $this->honeypotFields();
        $this->travel(5)->seconds();

        $this->postJson('/contact', [...self::MESSAGE, ...Typed::keyed($fields)])->assertOk();

        $this->assertSame(0, SupportTicket::count());
        Mail::assertNotQueued(ContactMessageReceivedMail::class);
        Mail::assertQueued(ContactMessageMail::class, fn (ContactMessageMail $mail): bool => str_contains($mail->render(), 'They weren’t signed in, so the address is only what they typed.')
            && str_contains($mail->render(), 'An account uses this address.'));
    }

    public function test_with_no_team_inbox_set_it_still_reaches_someone(): void
    {
        Mail::fake();
        config(['mail.admin_recipients' => []]);
        $fields = $this->honeypotFields();
        $this->travel(5)->seconds();

        $this->postJson('/contact', [...self::MESSAGE, ...Typed::keyed($fields)])->assertOk();

        Mail::assertQueued(ContactMessageMail::class, fn (ContactMessageMail $mail): bool => $mail->hasTo(config()->string('mail.support_address')));
    }

    public function test_a_bot_that_fills_the_hidden_field_sends_nothing(): void
    {
        Mail::fake();
        $fields = $this->honeypotFields();
        $this->travel(5)->seconds();
        $fields[(string) array_key_first($fields)] = 'bot';

        // The spam check answers with a blank page, which the form does not take for "sent".
        $response = $this->postJson('/contact', [...self::MESSAGE, ...Typed::keyed($fields)])->assertOk();
        $this->assertStringNotContainsString('"sent":true', (string) $response->getContent());

        Mail::assertNothingQueued();
    }

    /**
     * The fields the page serves, as the form sends them back.
     *
     * @return array<string, mixed>
     */
    private function honeypotFields(): array
    {
        $honeypot = json_decode(html_entity_decode(
            (string) str((string) $this->get('/contact')->assertOk()->getContent())->match('/data-honeypot="([^"]+)"/')
        ), true);
        $this->assertIsArray($honeypot, 'the page does not carry the spam check fields');

        return [Typed::string($honeypot['name'] ?? null) => '', Typed::string($honeypot['valid_from_field'] ?? null) => $honeypot['valid_from'] ?? null];
    }
}
