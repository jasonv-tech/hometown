<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\Address;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\JoinClause;

/** What every inbox row needs, read in one query each: the app polls the inbox every few seconds. */
final readonly class InboxPrefetch
{
    /**
     * @param  array<int, int>  $unread  messages someone else sent after the reader's last read, by thread
     * @param  array<int, int>  $proThreads  the pro's conversation about each job, by appointment
     * @param  array<int, Customer>  $smsCustomers  the texting customers, by id
     */
    public function __construct(public array $unread, public array $proThreads, public array $smsCustomers) {}

    /** @param Collection<int, ChatThread> $threads */
    public static function for(Collection $threads, int $readerId): self
    {
        $ids = array_values(array_filter($threads->modelKeys(), is_int(...)));
        $jobs = array_values(array_unique(array_filter($threads->pluck('appointment_id')->all(), is_int(...))));
        $customers = [];
        foreach ($threads as $thread) {
            $customerId = $thread->metaId('sms_customer_id');
            if ($customerId > 0) {
                $customers[] = $customerId;
            }
        }

        return new self(self::unread($ids, $readerId), self::proThreads($jobs), self::customers(array_values(array_unique($customers))));
    }

    /**
     * SMS customers write with no user id, so no id counts as someone else; system rows are plumbing and never count.
     *
     * @param  list<int>  $threadIds
     * @return array<int, int>
     */
    private static function unread(array $threadIds, int $readerId): array
    {
        $counts = ChatMessage::query()->whereIn('chat_messages.thread_id', $threadIds)
            ->where(static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->whereNull('chat_messages.user_id')->orWhere('chat_messages.user_id', '!=', $readerId))
            ->where('chat_messages.role', '!=', 'system')
            ->leftJoin('chat_reads', static fn (JoinClause $join): JoinClause => $join->on('chat_reads.thread_id', '=', 'chat_messages.thread_id')->where('chat_reads.user_id', $readerId))
            ->where(static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->whereNull('chat_reads.read_at')->orWhereColumn('chat_messages.created_at', '>', 'chat_reads.read_at'))
            ->groupBy('chat_messages.thread_id')->toBase()->selectRaw('chat_messages.thread_id AS tid, COUNT(*) AS unread')->pluck('unread', 'tid');

        return self::intMap($counts->all());
    }

    /**
     * @param  list<int>  $jobs
     * @return array<int, int>
     */
    private static function proThreads(array $jobs): array
    {
        return $jobs === [] ? [] : self::intMap(ChatThread::query()->where('is_ai_chat', false)->whereIn('appointment_id', $jobs)->orderByDesc('id')->toBase()->pluck('id', 'appointment_id')->all());
    }

    /**
     * The customers with their primary address set, two queries for the whole inbox.
     *
     * @param  list<int>  $ids
     * @return array<int, Customer>
     */
    private static function customers(array $ids): array
    {
        $customers = [];
        foreach ($ids === [] ? [] : Customer::query()->whereIn('id', $ids)->get() as $customer) {
            $customers[$customer->id] = $customer;
        }

        $addressIds = array_values(array_filter(array_map(static fn (Customer $customer): mixed => $customer->primary_address_id, $customers), is_int(...)));
        $addresses = $addressIds === [] ? [] : Address::query()->whereIn('id', $addressIds)->get()->keyBy('id')->all();
        foreach ($customers as $customer) {
            $customer->setRelation('primaryAddress', is_int($customer->primary_address_id) ? $addresses[$customer->primary_address_id] ?? null : null);
        }

        return $customers;
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return array<int, int>
     */
    private static function intMap(array $rows): array
    {
        $map = [];
        foreach ($rows as $key => $value) {
            if (is_numeric($key) && is_numeric($value)) {
                $map[(int) $key] = (int) $value;
            }
        }

        return $map;
    }
}
