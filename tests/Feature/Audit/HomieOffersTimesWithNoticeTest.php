<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Services\SchedulingService;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/**
 * What Homie offers keeps the pro's notice even while the pro is talking to the customer (Rosa, 6-nov: Monday offered
 * on Friday morning). A time the pro agrees by hand is theirs; the notice is lifted only when the pro is the one asking.
 */
final class HomieOffersTimesWithNoticeTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private ChatThread $thread;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Friday 2 October, 11:50 in Biloxi: four business days of notice would start Thursday the 8th.
        Date::setTestNow(Date::parse('2026-10-02 16:50:00', 'UTC'));
        $owner = User::factory()->create(['first_name' => 'Jason', 'is_contractor' => true]);
        $this->company = Company::create(['owner_id' => $owner->id, 'name' => 'Hometown Workforce', 'is_active' => true, 'is_admin' => false]);
        ProviderAvailability::create([
            'company_id' => $this->company->id, 'date' => null, 'slots' => [['start' => '09:00', 'end' => '16:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);
        $this->thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'is_ai_active' => true]);
        $this->thread->setMeta('sms_contractor_user_id', (string) $owner->id);
    }

    public function test_with_the_owner_in_the_conversation_the_offer_keeps_the_notice(): void
    {
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => 'Could you come by today?'])
            ->forceFill(['created_at' => Date::now()->subMinutes(5)])->save();
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'contractor', 'content' => 'Sure. 12:30?'])
            ->forceFill(['created_at' => Date::now()->subMinutes(2)])->save();

        $this->assertSame('2026-10-08', $this->firstOffered()->toDateString());
    }

    /** Rosa, 6-nov: Jason was on his way, she said she would be there, and Homie offered her Monday on a Friday. */
    public function test_kaleys_friday_offers_nothing_before_thursday(): void
    {
        Date::setTestNow(Date::parse('2026-11-06 10:48:00', 'America/Chicago'));
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => 'You had told me 10 this morning. Is there a better time for you?'])
            ->forceFill(['created_at' => Date::now()->subMinutes(130)])->save();
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'contractor', 'content' => 'Im about 30 minutes away'])
            ->forceFill(['created_at' => Date::now()->subMinutes(17)])->save();
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => 'Ok I will be there'])
            ->forceFill(['created_at' => Date::now()->subMinutes(15)])->save();

        $this->assertSame('2026-11-12', $this->firstOffered()->toDateString());
    }

    public function test_the_owner_asking_has_no_notice(): void
    {
        $this->thread->setMeta('sms_is_self', '1');
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => 'Book me in this afternoon']);

        $this->assertSame('2026-10-02', $this->firstOffered()->toDateString());
    }

    /** Rosa Delgado, 28-oct: Jason's opening text was taken for him coordinating, and Homie offered the next morning. */
    public function test_the_owners_opening_text_does_not_lift_the_notice(): void
    {
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'contractor', 'content' => 'Jason here, we just spoke about running electrical for exterior lights. Please reply with your name, service address, a short description of the work, and any related pictures. Thanks'])
            ->forceFill(['created_at' => Date::now()->subMinutes(11)])->save();
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => "Rosa Delgado\n88 Magnolia Ave. Long Beach 39560\nAdd electrical for exterior floodlights."])
            ->forceFill(['created_at' => Date::now()->subMinutes(8)])->save();
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => '2, one on either side of the patio']);

        $this->assertSame('2026-10-08', $this->firstOffered()->toDateString());
    }

    public function test_without_the_owner_the_notice_still_holds(): void
    {
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => 'When can you come?']);

        $this->assertSame('2026-10-08', $this->firstOffered()->toDateString());
    }

    private function firstOffered(): Carbon
    {
        $slots = resolve(SchedulingService::class)->proposeTimes(null, 3, null, 120, $this->company->id, null, $this->thread);

        return Date::parse(Typed::stringOrNull(data_get($slots, '0.start')))->setTimezone('America/Chicago');
    }
}
