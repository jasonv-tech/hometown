<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Actions\Crm\CreateCustomerAction;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\User;
use App\Support\TextLine;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class OpenInboundConversationAction
{
    public function __construct(
        private CreateCustomerAction $createCustomerAction, ) {}

    public function execute(string $from, string $to, ?User $owner, bool $isSelf): ChatThread
    {
        $session = TextLine::sessionKey($from, $to);
        $thread = ChatThread::query()->firstOrCreate(['origin_type' => 'sms', 'session_id' => $session], ['is_ai_chat' => true, 'is_guest' => true]);
        if ($isSelf && $thread->metaText('sms_is_self') === '') {
            $thread->setMeta('sms_is_self', '1');
        }

        if (! $thread->wasRecentlyCreated) {
            return $thread;
        }

        $thread->setMeta('sms_customer_phone', $from);
        $thread->setMeta('sms_business_number', $to);
        $thread->forceFill(['is_ai_active' => $thread->is_ai_active ?? true])->save();
        if (! $owner instanceof User) {
            Log::warning('[SmsConversation] Unrouted inbound SMS: no AppPhoneSetting for business number', ['to' => $to, 'thread_id' => $thread->id]);

            return $thread;
        }

        $thread->setMeta('sms_contractor_user_id', $owner->id);
        if (! $isSelf) {
            $this->captureCustomer($thread, $owner, $from, $session);
        }

        return $thread;
    }

    /** A new texting number becomes a customer of the pro's company, filled in as the conversation tells who they are. */
    private function captureCustomer(ChatThread $thread, User $owner, string $from, string $session): void
    {
        $company = Company::query()->where('owner_id', $owner->id)->first();
        if ($company === null) {
            return;
        }

        try {
            $customer = $this->createCustomerAction->execute($company->id, [
                'phone_e164' => $from, 'first_name' => '', 'last_name' => '', 'source' => 'sms',
                'source_ref' => $session, 'sms_opt_in' => true, 'tags_text' => 'SMS lead',
            ]);
            $thread->setMeta('sms_customer_id', $customer->id);
        } catch (Throwable $throwable) {
            Log::warning('[SmsConversation] customer resolve failed: '.$throwable->getMessage());
        }
    }
}
