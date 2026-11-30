<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Services\LeadCaptureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The inbox shows a customer's name, address and service before a job is booked because they are saved as the
 * assistant learns them, not only inside the booking transaction.
 */
final class LeadCaptureTest extends TestCase
{
    use RefreshDatabase;

    public function test_captures_name_and_address_before_any_booking(): void
    {
        [$thread, $customer] = $this->seedThread();

        resolve(LeadCaptureService::class)->capture($thread, [
            'all_data' => ['customer_name' => 'Krystof Novak'],
            'normalized_address' => [
                'address_line' => '16485 Heatherwood Dr',
                'city' => 'Gulfport',
                'state' => 'MS',
                'zipcode' => '39503',
            ],
        ]);

        $customer->refresh();
        $this->assertSame('Krystof', $customer->first_name);
        $this->assertSame('Novak', $customer->last_name);
        $this->assertNotNull($customer->primary_address_id);
        $this->assertSame('16485 Heatherwood Dr', $customer->primaryAddress?->line1);
        $this->assertSame('Gulfport', $customer->primaryAddress->city);
    }

    public function test_never_overwrites_a_hand_edited_name_or_address(): void
    {
        [$thread, $customer] = $this->seedThread([
            'first_name' => 'Edited', 'last_name' => 'ByHand',
        ]);
        $address = $customer->addresses()->create(['label' => 'service', 'line1' => 'Original St']);
        $customer->update(['primary_address_id' => $address->id]);

        resolve(LeadCaptureService::class)->capture($thread, [
            'all_data' => ['customer_name' => 'AI Guess'],
            'normalized_address' => ['address_line' => 'AI Street', 'city' => 'Nowhere'],
        ]);

        $customer->refresh();
        $this->assertSame('Edited', $customer->first_name);
        $this->assertSame('ByHand', $customer->last_name);
        $this->assertSame('Original St', $customer->primaryAddress?->line1);
    }

    public function test_captures_the_tentative_service_and_the_computed_price_on_thread_metas(): void
    {
        [$thread] = $this->seedThread();

        resolve(LeadCaptureService::class)->capture($thread, [
            'service_hint' => 'Blinds Installation',
        ], [
            'price_range' => '$280-$336',
            'price_min' => 280,
            'price_max' => 336,
            'price_is_computed' => true,
        ]);

        $this->assertSame('Blinds Installation', $thread->getMeta(LeadCaptureService::META_SERVICE));
        $this->assertSame('$280-$336', $thread->getMeta(LeadCaptureService::META_PRICE_RANGE));
        $this->assertSame('280', $thread->getMeta(LeadCaptureService::META_PRICE_MIN));
        $this->assertSame('336', $thread->getMeta(LeadCaptureService::META_PRICE_MAX));
    }

    public function test_a_price_only_the_model_wrote_never_reaches_the_card(): void
    {
        // The card in the owner's inbox must not read the model's own figure, written before any check ran.
        [$thread] = $this->seedThread();

        resolve(LeadCaptureService::class)->capture($thread, [
            'service_hint' => 'Siding repair',
            'estimated_price_min' => 432,
            'estimated_price_max' => 648,
            'estimated_price_range' => '$432-$648',
        ], [
            'price_range' => '$432-$648',
            'price_min' => 432,
            'price_max' => 648,
            'price_is_computed' => false,
        ]);

        $this->assertSame('Siding repair', $thread->getMeta(LeadCaptureService::META_SERVICE));
        $this->assertNull($thread->getMeta(LeadCaptureService::META_PRICE_RANGE));
    }

    public function test_skips_self_booking_threads(): void
    {
        [$thread, $customer] = $this->seedThread();
        $thread->setMeta('sms_is_self', '1');

        resolve(LeadCaptureService::class)->capture($thread, [
            'all_data' => ['customer_name' => 'Should Not Apply'],
        ]);

        $customer->refresh();
        $this->assertSame('', $customer->first_name);
    }

    public function test_a_capture_failure_never_bubbles_up(): void
    {
        [$thread] = $this->seedThread();
        $thread->setMeta('sms_customer_id', '999999');
        $this->expectNotToPerformAssertions();

        resolve(LeadCaptureService::class)->capture($thread, [
            'all_data' => ['customer_name' => 'Ghost'],
        ]);
    }

    /**
     * @param  array<string, string>  $customerAttrs
     * @return array{ChatThread, Customer}
     */
    private function seedThread(array $customerAttrs = []): array
    {
        $owner = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('o').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'role' => 'contractor',
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);
        $customer = Customer::create(array_merge([
            'company_id' => $company->id,
            'first_name' => '',
            'last_name' => '',
            'phone_e164' => '+12285550123',
            'source' => 'sms',
        ], $customerAttrs));
        $thread = ChatThread::create([
            'origin_type' => 'sms',
            'session_id' => uniqid('s'),
            'is_ai_chat' => true,
        ]);
        $thread->setMeta('sms_customer_id', (string) $customer->id);
        $thread->setMeta('sms_contractor_user_id', (string) $owner->id);

        return [$thread, $customer];
    }
}
