<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * Nearly every notice a customer gets is a reply from the assistant, and each
 * was titled "Homie": a list of fourteen could not be told apart. The title
 * says what the reply brought, a price, openings or a booking, and for what.
 */
final class ANotificationSaysWhatHappenedTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private ChatThread $thread;

    private int $minute = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        $this->customer = User::factory()->create(['first_name' => 'Maria']);
        $this->thread = ChatThread::create(['is_ai_chat' => true]);
    }

    /**
     * A job's notices are not its text messages word for word (a phone number to call while the page offers another
     * pro, a review link to someone already signed in): each says what happened and to which job, dated as the portal
     * writes it.
     */
    public function test_a_jobs_notices_say_what_happened_to_it(): void
    {
        Mail::fake();
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'service_title' => 'Gutter cleaning', 'scheduled_at' => Date::parse('2026-10-05 10:00', Timezone::BUSINESS)->utc(),
        ]);
        $notices = resolve(AppointmentNotifier::class);
        $notices->notifyDeclined($job);
        $this->travel(1)->minutes();
        $notices->notifyComplete($job);

        $page = $this->viewed($this->actingAs($this->customer)->get('/portal/client/notifications')->assertOk(), 'notifications');

        $this->assertSame(
            [
                ['done', 'Done: Gutter cleaning', 'Whitfield Fence & Deck finished Gutter cleaning.'],
                ['declined', 'Declined: Gutter cleaning', 'Your Gutter cleaning appointment with Whitfield Fence & Deck on Mon, Oct 5, 10:00 AM won’t go ahead. Homie can find you another pro.'],
            ],
            $page->map(fn (mixed $n): array => [data_get($n, 'kind'), data_get($n, 'title'), data_get($n, 'message')])->all(),
        );
        $this->assertSame(['booking_declined', 'work_complete'], Notification::where('receiver_id', $this->customer->id)->orderBy('id')->pluck('event')->all());
    }

    public function test_each_reply_is_titled_by_what_it_brought(): void
    {
        $asked = ['ai_result' => ['service_hint' => 'gutter cleaning']];
        $priced = ['ai_result' => ['service_hint' => 'gutter cleaning', 'price' => '$150-$200']];

        $this->reply('Hello! What can we help with around the house?');
        $this->reply('Hi Maria, we can help with that. How many stories is the house?', $asked);
        $this->reply('**$150-$200** for labor, materials not included. Does Thursday work?', $priced);
        $this->reply('The earliest opening is Thursday, October 1 at 8:00 AM. Does that work for you?', $priced);
        $this->reply('You are booked for Thursday, October 1 at 8:00 AM.', $priced + ['appointment_confirmed' => true]);
        $this->reply('Your gutter cleaning on Thursday is cancelled.', ['ai_result' => $priced['ai_result'] + ['cancel_confirmed' => true]]);

        $this->assertSame([
            'Homie',
            'Homie · Gutter cleaning',
            'Price: Gutter cleaning',
            'Openings: Gutter cleaning',
            'Booked: Gutter cleaning',
            'Cancelled: Gutter cleaning',
        ], $this->titles());
    }

    public function test_a_long_request_is_cut_at_a_word(): void
    {
        $this->reply('**$206-$274** for labor.', ['ai_result' => [
            'service_hint' => 'window recaulking for eight to ten windows and two hardwired smoke detectors', 'price' => '$206-$274',
        ]]);

        $this->assertSame(['Price: Window recaulking for eight to ten windows and…'], $this->titles());
    }

    /** On a phone the line must not run out on who the pro is before the price it is titled for. */
    public function test_a_price_notice_starts_at_the_price(): void
    {
        $this->reply('Hometown Workforce will send a verified professional from Whitfield Fence & Deck to handle your gutter cleaning, and they know the area well. **$150-$200** for labor, materials not included. Does Thursday work?', ['ai_result' => ['service_hint' => 'gutter cleaning', 'price' => '$150-$200']]);

        $row = $this->viewed($this->actingAs($this->customer)->get('/portal/client/notifications'), 'notifications')->first();

        $this->assertSame('$150-$200 for labor, materials not included.', data_get($row, 'message'));
    }

    /** "Time on site: about 4.": the price's sentence was cut at the point of "4.5 hours". */
    public function test_a_decimal_point_does_not_end_the_price_sentence(): void
    {
        $priced = ['ai_result' => ['service_hint' => 'gutter cleaning', 'price' => '$96-$144']];
        $this->reply("**$96-$144** (labor only, materials not included)\n\n**Time on site:** About **4.5 hours**\n\n**What this covers:**\n• 1 gutter cleaning visit", $priced);
        $this->reply('About 4.5 hours on site, and **$1,234.50** for labor. Does Thursday work?', $priced);

        $rows = $this->viewed($this->actingAs($this->customer)->get('/portal/client/notifications'), 'notifications');

        $this->assertSame(
            ['About 4.5 hours on site, and $1,234.50 for labor.', '$96-$144 (labor only, materials not included)'],
            $rows->pluck('message')->all(),
        );
    }

    /** @param array<string, mixed> $metadata */
    private function reply(string $content, array $metadata = []): void
    {
        $message = ChatMessage::create([
            'thread_id' => $this->thread->id, 'user_id' => null, 'role' => 'assistant', 'content' => $content, 'metadata' => $metadata,
        ]);
        Notification::create([
            'receiver_id' => $this->customer->id, 'type' => 'chat_message_received', 'notifiable_type' => 'chat_message',
            'notifiable_id' => $message->id, 'message' => $content, 'is_read' => false, 'sent_at' => now()->addMinutes(++$this->minute),
        ]);
    }

    /** @return list<string|null> oldest first */
    private function titles(): array
    {
        return array_values(array_map(Typed::stringOrNull(...), $this->viewed($this->actingAs($this->customer)->get('/portal/client/notifications')->assertOk(), 'notifications')
            ->pluck('title')->reverse()->all()));
    }
}
