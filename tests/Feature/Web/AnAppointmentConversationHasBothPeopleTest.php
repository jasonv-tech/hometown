<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;

/**
 * Appointment threads were written with the class name as origin_type while the morph map looks for 'appointment', and
 * the client portal set columns chat_threads does not have. Every visit opened another thread with nobody in it: the
 * pro's inbox never listed it and no message notified anyone. With strict models the page answered 500.
 */
final class AnAppointmentConversationHasBothPeopleTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $customer;

    private Appointment $appointment;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $this->appointment = Appointment::create([
            'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Fence repair',
        ]);
    }

    public function test_opening_an_appointment_opens_its_conversation_with_both_people(): void
    {
        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();

        $thread = $this->appointment->thread()->firstOrFail();
        $this->assertSame($this->appointment->id, $thread->appointment_id);
        $this->assertSame([$this->pro->id, $this->customer->id], $this->peopleIn($thread));
    }

    public function test_opening_it_again_keeps_one_conversation(): void
    {
        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();
        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();

        $this->assertSame(1, $this->appointment->thread()->count());
    }

    public function test_a_conversation_nobody_was_in_gets_both_people(): void
    {
        $thread = $this->appointment->thread()->create(['is_ai_chat' => false]);

        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();

        $this->assertSame([$this->pro->id, $this->customer->id], $this->peopleIn($thread));
    }

    public function test_what_the_customer_writes_reaches_the_pro(): void
    {
        $this->actingAs($this->customer)
            ->postJson("/portal/client/appointments/{$this->appointment->id}/send", ['message' => 'Can you come an hour later?'])
            ->assertOk();

        $this->assertTrue(Notification::where('receiver_id', $this->pro->id)->where('type', 'chat_message_received')->exists(), 'the pro was not told');
    }

    public function test_the_repair_leaves_one_conversation_per_appointment_with_everything_in_it(): void
    {
        // As production has them: the class name as origin_type, one thread per visit, messages spread out.
        $thread = fn (bool $assistant = false): int => DB::table('chat_threads')->insertGetId([
            'origin_type' => Appointment::class, 'origin_id' => $this->appointment->id,
            'is_ai_chat' => $assistant, 'created_at' => now(), 'updated_at' => now(),
        ]);
        [$first, $second, $third] = [$thread(), $thread(), $thread()];
        $assistant = $thread(true);
        foreach ([[$first, 'Is Friday still on?'], [$third, 'Can you come an hour later?']] as [$id, $text]) {
            DB::table('chat_messages')->insert(['thread_id' => $id, 'user_id' => $this->customer->id, 'role' => 'user', 'content' => $text, 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->migrate('2026_09_25_000004_one_thread_per_appointment_with_both_people.php');

        $kept = $this->appointment->thread()->firstOrFail();
        $this->assertSame($first, $kept->id);
        $this->assertSame(['Is Friday still on?', 'Can you come an hour later?'], $kept->messages()->orderBy('id')->pluck('content')->all());
        $this->assertSame([$this->pro->id, $this->customer->id], $this->peopleIn($kept));
        $this->assertSame($this->appointment->id, $kept->appointment_id);
        $this->assertSoftDeleted('chat_threads', ['id' => $second]);
        $this->assertSoftDeleted('chat_threads', ['id' => $third]);
        $this->assertSame([], ChatParticipant::where('thread_id', $assistant)->pluck('user_id')->all(), 'a conversation with the assistant stays private');
    }

    /** The customer's chat with Homie about the job is theirs alone; the pro is never added to it. */
    public function test_the_customers_chat_with_homie_is_never_taken_for_the_conversation(): void
    {
        $homie = ChatThread::create(['origin_type' => 'appointment', 'origin_id' => $this->appointment->id, 'is_ai_chat' => true]);
        ChatParticipant::create(['thread_id' => $homie->id, 'user_id' => $this->customer->id, 'joined_at' => now()]);

        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();

        $this->assertSame([$this->customer->id], $this->peopleIn($homie));
        $this->assertNotSame($homie->id, $this->appointment->thread()->firstOrFail()->id);
    }

    /** Someone who got into the conversation (or a pro the job was moved away from) is taken out. */
    public function test_only_the_customer_and_the_pro_stay_in_it(): void
    {
        $stranger = User::factory()->create();
        $thread = $this->appointment->thread()->create(['is_ai_chat' => false]);
        ChatParticipant::create(['thread_id' => $thread->id, 'user_id' => $stranger->id, 'joined_at' => now()]);

        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();

        $this->assertSame([$this->pro->id, $this->customer->id], $this->peopleIn($thread));
    }

    /** Staff whose role sits in user_roles, not in their own column, were put out of the thread on every visit. */
    public function test_the_team_stays_in_it_however_they_hold_their_role(): void
    {
        $support = User::factory()->create(['role' => 'user']);
        $support->roles()->attach(Role::create(['name' => 'Support', 'slug' => 'support']));
        $thread = $this->appointment->thread()->create(['is_ai_chat' => false]);
        ChatParticipant::create(['thread_id' => $thread->id, 'user_id' => $support->id, 'joined_at' => now()]);

        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();

        $this->assertContains($support->id, $this->peopleIn($thread));
    }

    /** The app could open a thread tied to any appointment id and sit in it. */
    public function test_the_app_cannot_tie_a_new_thread_to_an_appointment(): void
    {
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')->postJson('/api/chats', [
            'is_ai_chat' => false, 'origin_type' => 'appointment', 'origin_id' => $this->appointment->id,
        ])->assertSuccessful();

        $this->assertSame(0, ChatThread::where('origin_type', 'appointment')->where('origin_id', $this->appointment->id)->count());
    }

    public function test_reassigning_the_job_moves_the_conversation_to_the_new_pro(): void
    {
        $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk();
        $newPro = User::factory()->create(['is_contractor' => true, 'contractor_status' => User::CONTRACTOR_STATUS_APPROVED, 'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED, 'contractor_account_status' => User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE, 'is_active' => true]);
        $newCompany = Company::create(['owner_id' => $newPro->id, 'name' => 'Gulf Coast Fence', 'is_active' => true]);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post("/dashboard/v2/appointments/{$this->appointment->id}/assign-contractor", ['company_id' => $newCompany->id])
            ->assertRedirect();

        $this->assertSame(
            collect([$newPro->id, $this->customer->id])->sort()->values()->all(),
            $this->peopleIn($this->appointment->thread()->firstOrFail()),
        );
    }

    /** The page carried the pro's whole company (money columns included) and the system's notes. */
    public function test_the_customers_page_carries_no_company_internals_or_system_notes(): void
    {
        $this->appointment->company?->forceFill(['funds' => 81234.56, 'revenue' => 99001.11])->save();
        $thread = $this->appointment->thread()->create(['is_ai_chat' => false, 'appointment_id' => $this->appointment->id]);
        $thread->messages()->create(['role' => 'system', 'content' => 'SYSTEM EVENT: This chat was created automatically by the AI for a new appointment.']);
        $thread->messages()->create(['role' => 'user', 'user_id' => $this->pro->id, 'content' => 'See you Thursday.']);

        $html = $this->actingAs($this->customer)->get("/portal/client/appointments/{$this->appointment->id}")->assertOk()->getContent();

        $this->assertStringContainsString('See you Thursday.', (string) $html);
        $this->assertStringNotContainsString('SYSTEM EVENT', (string) $html);
        $this->assertStringNotContainsString('81234', (string) $html);
        $this->assertStringNotContainsString('99001', (string) $html);
    }

    /** @return list<int> */
    private function peopleIn(ChatThread $thread): array
    {
        return array_values(array_map(Typed::int(...), ChatParticipant::where('thread_id', $thread->id)->orderBy('user_id')->pluck('user_id')->all()));
    }
}
