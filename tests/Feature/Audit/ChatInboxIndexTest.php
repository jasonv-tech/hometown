<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppPhoneSetting;
use App\Models\ChatMessage;
use App\Models\ChatRead;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ChatInboxIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_batched_unread_counts_and_customer_names(): void
    {
        [$owner, $company] = $this->makeContractor();
        [$thread] = $this->makeSmsThread($owner, $company);

        $this->message(Typed::int($thread->id), 'Old message', now()->subMinutes(10));
        $this->message(Typed::int($thread->id), 'New message 1', now()->subMinutes(2));
        $this->message(Typed::int($thread->id), 'New message 2', now()->subMinute());
        $this->message(Typed::int($thread->id), 'SYSTEM EVENT: Context sync', now()->subMinute(), 'system');
        ChatRead::create(['thread_id' => $thread->id, 'user_id' => $owner->id, 'read_at' => now()->subMinutes(5)]);

        Sanctum::actingAs($owner);
        $res = $this->getJson('/api/chats?surface=contractor');

        $res->assertOk();

        $row = collect($this->arr($res->json()))->firstWhere('id', $thread->id);
        $this->assertNotNull($row);
        $this->assertSame(2, data_get($row, 'unread_count'));
        $this->assertSame('Diana Cruz', data_get($row, 'customer.name'));
        $this->assertSame('sms', data_get($row, 'channel'));
        $this->assertNotEmpty($res->headers->get('ETag'));
    }

    public function test_unread_counts_are_isolated_per_thread(): void
    {
        [$owner, $company] = $this->makeContractor();
        [$threadA] = $this->makeSmsThread($owner, $company, '+15551230001');
        [$threadB] = $this->makeSmsThread($owner, $company, '+15551230002');

        $this->message(Typed::int($threadA->id), 'A1');
        $this->message(Typed::int($threadB->id), 'B1');
        $this->message(Typed::int($threadB->id), 'B2');

        Sanctum::actingAs($owner);
        $rows = collect($this->arr($this->getJson('/api/chats?surface=contractor')->json()));

        $this->assertSame(1, data_get($rows->firstWhere('id', $threadA->id), 'unread_count'));
        $this->assertSame(2, data_get($rows->firstWhere('id', $threadB->id), 'unread_count'));
    }

    public function test_mark_read_clears_unread_on_sms_threads_without_participant_rows(): void
    {
        [$owner, $company] = $this->makeContractor();
        [$thread] = $this->makeSmsThread($owner, $company);
        $this->message(Typed::int($thread->id), 'Hey there');
        $this->message(Typed::int($thread->id), 'Are you open today?');

        Sanctum::actingAs($owner);
        $before = collect($this->arr($this->getJson('/api/chats?surface=contractor')->json()))
            ->firstWhere('id', $thread->id);
        $this->assertSame(2, data_get($before, 'unread_count'));

        $this->postJson("/api/chats/{$thread->id}/read")->assertOk();

        $after = collect($this->arr($this->getJson('/api/chats?surface=contractor')->json()))
            ->firstWhere('id', $thread->id);
        $this->assertSame(0, data_get($after, 'unread_count'));
    }

    public function test_unchanged_inbox_returns_304_for_matching_etag(): void
    {
        [$owner, $company] = $this->makeContractor();
        [$thread] = $this->makeSmsThread($owner, $company);
        $this->message(Typed::int($thread->id), 'Hello');

        Sanctum::actingAs($owner);
        $first = $this->getJson('/api/chats?surface=contractor');
        $etag = $first->headers->get('ETag');

        $second = $this->getJson('/api/chats?surface=contractor', ['If-None-Match' => $etag]);
        $second->assertStatus(304);
        $this->assertSame('', $second->getContent());

        $this->message(Typed::int($thread->id), 'Something new');
        $third = $this->getJson('/api/chats?surface=contractor', ['If-None-Match' => $etag]);
        $third->assertOk();
        $this->assertNotSame($etag, $third->headers->get('ETag'));
    }

    /**
     * @return array{User, Company}
     */
    private function makeContractor(): array
    {
        $user = User::create([
            'first_name' => 'Con',
            'last_name' => Str::random(5),
            'email' => 'c'.Str::random(8).'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
            'is_contractor' => true,
            'active_profile' => 'contractor',
        ]);
        $company = Company::create(['owner_id' => $user->id, 'name' => 'Co '.Str::random(4), 'is_active' => true]);
        AppPhoneSetting::create(['user_id' => $user->id, 'telnyx_number' => '+15550001111', 'status' => 'active']);

        return [$user, $company];
    }

    /**
     * @return array{ChatThread, Customer}
     */
    private function makeSmsThread(User $owner, Company $company, string $phone = '+15551230001'): array
    {
        $customer = Customer::create([
            'company_id' => $company->id,
            'first_name' => 'Diana',
            'last_name' => 'Cruz',
            'phone_e164' => $phone,
            'source' => 'sms',
        ]);
        $thread = ChatThread::create([
            'is_ai_chat' => true,
            'is_ai_active' => true,
            'origin_type' => 'sms',
        ]);
        $thread->setMeta('sms_contractor_user_id', (string) $owner->id);
        $thread->setMeta('sms_customer_phone', $phone);
        $thread->setMeta('sms_customer_id', (string) $customer->id);

        return [$thread, $customer];
    }

    private function message(
        int $threadId,
        string $content,
        ?DateTimeInterface $at = null,
        string $role = 'user',
    ): void {
        $m = ChatMessage::create([
            'thread_id' => $threadId,
            'user_id' => null,
            'role' => $role,
            'content' => $content,
        ]);
        if ($at instanceof DateTimeInterface) {
            $m->created_at = Date::instance($at);
            $m->save();
        }
    }
}
