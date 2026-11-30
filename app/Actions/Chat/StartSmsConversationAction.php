<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Actions\Crm\CreateCustomerAction;
use App\Actions\Crm\UpdateCustomerAction;
use App\Actions\Messaging\RelayOutboundTextAction;
use App\Domain\Messaging\NoBusinessLine;
use App\Models\AppPhoneSetting;
use App\Models\ChatMessage;
use App\Models\ChatRead;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Support\TextLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A pro texts a customer from the inbox, from their business line: the thread is keyed as an inbound text would key it,
 * so the reply lands in the same one, and Homie stays off because a person started it.
 */
final readonly class StartSmsConversationAction
{
    public function __construct(
        private RelayOutboundTextAction $relayOutboundTextAction,
        private CreateCustomerAction $createCustomerAction,
        private UpdateCustomerAction $updateCustomerAction, ) {}

    /**
     * @param  array{phone: string, customer_id: int|null, customer_name: string|null, message: string}  $input
     *
     * @throws NoBusinessLine
     */
    public function execute(User $pro, array $input): ChatThread
    {
        $line = AppPhoneSetting::query()->where('user_id', $pro->id)->whereNotNull('telnyx_number')->first();
        if (! $line instanceof AppPhoneSetting) {
            throw new NoBusinessLine;
        }

        $business = TextLine::e164(is_string($line->telnyx_number) ? $line->telnyx_number : '');
        $phone = TextLine::e164($input['phone']);
        $session = TextLine::sessionKey($phone, $business);
        $thread = DB::transaction(function () use ($pro, $input, $business, $phone, $session): ChatThread {
            $thread = ChatThread::query()->firstOrCreate(['origin_type' => 'sms', 'session_id' => $session], ['is_ai_chat' => false, 'is_guest' => true, 'is_ai_active' => false]);
            $thread->forceFill(['is_ai_chat' => false, 'is_ai_active' => false])->save();
            $thread->setMeta('sms_customer_phone', $phone);
            $thread->setMeta('sms_business_number', $business);
            $thread->setMeta('sms_contractor_user_id', $pro->id);

            $customer = $this->customerFor($pro, $input, $phone, $session);
            if ($customer !== null) {
                $thread->setMeta('sms_customer_id', $customer);
            }

            // On the business side, as the pro's own line: on a text thread only the customer is the user.
            ChatMessage::query()->create(['thread_id' => $thread->id, 'user_id' => $pro->id, 'role' => 'contractor', 'content' => $input['message'], 'metadata' => ['channel' => 'sms', 'outbound' => true]]);
            ChatRead::query()->updateOrCreate(['thread_id' => $thread->id, 'user_id' => $pro->id], ['read_at' => now()]);

            return $thread;
        });
        try {
            $this->relayOutboundTextAction->execute($thread, $input['message']);
        } catch (Throwable $throwable) {
            Log::warning('[ChatController] startSms relay failed: '.$throwable->getMessage());
        }

        return $thread;
    }

    /**
     * The CRM customer the thread names: the one the app sent when it belongs to the pro's company, else one made from
     * the phone and name, as an inbound text makes it. Null when the pro has no company or the customer cannot be made.
     *
     * @param  array{phone: string, customer_id: int|null, customer_name: string|null, message: string}  $input
     */
    private function customerFor(User $pro, array $input, string $phone, string $session): ?int
    {
        $company = Company::query()->where('owner_id', $pro->id)->value('id');
        if (! is_int($company)) {
            return null;
        }

        $asked = $input['customer_id'];
        if ($asked !== null && Customer::query()->where('company_id', $company)->whereKey($asked)->exists()) {
            return $asked;
        }

        try {
            return $this->made($company, trim($input['customer_name'] ?? ''), $phone, $session)->id;
        } catch (Throwable $throwable) {
            Log::warning('[ChatController] startSms customer resolve failed: '.$throwable->getMessage());

            return null;
        }
    }

    private function made(int $company, string $name, string $phone, string $session): Customer
    {
        $parts = $name === '' ? [] : preg_split('/\s+/', $name, 2);
        $first = is_array($parts) ? $parts[0] ?? '' : '';
        $last = is_array($parts) ? $parts[1] ?? '' : '';
        $attributes = ['phone_e164' => $phone, 'first_name' => $first, 'last_name' => $last, 'source' => 'sms', 'source_ref' => $session, 'sms_opt_in' => true];
        $customer = $this->createCustomerAction->execute($company, $name === '' ? [...$attributes, 'tags_text' => 'SMS lead'] : $attributes);

        return $name !== '' && trim($customer->full_name) === '' ? $this->updateCustomerAction->execute($customer, ['first_name' => $first, 'last_name' => $last]) : $customer;
    }
}
