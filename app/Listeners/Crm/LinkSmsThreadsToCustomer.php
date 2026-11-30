<?php

declare(strict_types=1);

namespace App\Listeners\Crm;

use App\Events\Crm\CustomerCreated;
use App\Models\ChatThread;
use App\Models\Meta;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\Log;
use Throwable;

class LinkSmsThreadsToCustomer
{
    public function handle(CustomerCreated $event): void
    {
        try {
            $customer = $event->customer;
            $phone = (string) ($customer->phone_e164 ?? '');
            if ($phone === '') {
                return;
            }

            $threadIds = Meta::where('metable_type', (new ChatThread)->getMorphClass())
                ->where('key', 'sms_customer_phone')
                ->where('value', $phone)
                ->pluck('metable_id');
            if ($threadIds->isEmpty()) {
                return;
            }

            $threads = ChatThread::whereIn('id', $threadIds)
                ->where('origin_type', 'sms')
                ->get();
            foreach ($threads as $thread) {
                if (Typed::given($thread->getMeta('sms_customer_id'))) {
                    continue;
                }

                $companyId = User::query()->find(Typed::int($thread->getMeta('sms_contractor_user_id')))?->company?->id;
                if ($companyId !== $customer->company_id) {
                    continue;
                }

                $thread->setMeta('sms_customer_id', $customer->id);
            }
        } catch (Throwable $throwable) {
            Log::warning('[LinkSmsThreadsToCustomer] failed: '.$throwable->getMessage());
        }
    }
}
