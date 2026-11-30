<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Services\LeadCaptureService;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Override;
use Tests\TestCase;

/**
 * A texting customer the assistant already identified reaches the inbox as a pending job card (name, service, price),
 * not as a bare phone number, booked or not.
 */
final class InboxPendingCardTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    private Customer $customer;

    private ChatThread $thread;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->contractor = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('o').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true,
            'is_contractor' => true, 'active_profile' => 'contractor',
        ]);
        $company = Company::create([
            'owner_id' => $this->contractor->id, 'name' => 'Co', 'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'company_id' => $company->id,
            'first_name' => 'Krystof', 'last_name' => 'Novak',
            'phone_e164' => '+12285550123', 'source' => 'sms',
        ]);
        $address = $this->customer->addresses()->create([
            'label' => 'service', 'line1' => '16485 Heatherwood Dr', 'city' => 'Gulfport', 'state' => 'MS',
        ]);
        $this->customer->update(['primary_address_id' => $address->id]);

        $this->thread = ChatThread::create([
            'origin_type' => 'sms', 'session_id' => uniqid('s'), 'is_ai_chat' => true,
        ]);
        $this->thread->setMeta('sms_customer_id', (string) $this->customer->id);
        $this->thread->setMeta('sms_contractor_user_id', (string) $this->contractor->id);
        $this->thread->setMeta('sms_customer_phone', '+12285550123');
    }

    public function test_an_unbooked_conversation_carries_its_pending_job(): void
    {
        $this->thread->setMeta(LeadCaptureService::META_SERVICE, 'Blinds Installation');
        $this->thread->setMeta(LeadCaptureService::META_PRICE_RANGE, '$280-$336');
        $this->thread->setMeta(LeadCaptureService::META_PRICE_MIN, '280');
        $this->thread->setMeta(LeadCaptureService::META_PRICE_MAX, '336');

        Sanctum::actingAs($this->contractor);
        $res = $this->getJson('/api/chats?surface=contractor')->assertOk();

        $row = collect($this->arr($res->json()))->firstWhere('id', $this->thread->id);
        $this->assertNotNull($row, 'the SMS thread should reach the contractor inbox');
        $this->assertSame('pending', data_get($row, 'pending.status'));
        $this->assertSame('Krystof Novak', data_get($row, 'pending.client_name'));
        $this->assertSame('Blinds Installation', data_get($row, 'pending.service_type'));
        $this->assertSame('$280-$336', data_get($row, 'pending.price_range'));
        $this->assertStringContainsString('Heatherwood', Typed::string(data_get($row, 'pending.address')));
        $this->assertSame('16485 Heatherwood Dr, Gulfport, MS', data_get($row, 'customer.address'));
    }

    public function test_a_conversation_with_nothing_captured_yet_has_no_pending_card(): void
    {
        $this->customer->update(['first_name' => '', 'last_name' => '']);

        Sanctum::actingAs($this->contractor);
        $res = $this->getJson('/api/chats?surface=contractor')->assertOk();

        $row = collect($this->arr($res->json()))->firstWhere('id', $this->thread->id);
        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('pending', $this->arr($row));
    }
}
