<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * A pro's conversations: with customers about their jobs, and with the people who text the pro's line. A text
 * conversation has no participant rows (its owner is on the metas), and the owner texting their own line is not one.
 * A message is the customer's when neither the pro nor Homie wrote it; system notes and private words are nobody's.
 */
trait HoldsTheProsConversations
{
    /** How many conversations wait for the pro: the customer wrote last and Homie does not answer for them. */
    public static function waitingFor(User $pro): int
    {
        $query = self::query()->ofPro($pro);
        if ($pro->may('sms.compose')) {
            $query->where(static fn (Builder $nobodyAnswers): \Illuminate\Contracts\Database\Query\Builder => $nobodyAnswers->where('origin_type', '!=', 'sms')->orWhereNull('origin_type')->orWhere('is_ai_active', false));
        }

        // STOP and START ask for no answer.
        return $query->whereHas('messages', static fn (Builder $message): \Illuminate\Contracts\Database\Query\Builder => self::theCustomers($message, $pro)
            ->whereNull('chat_messages.metadata->keyword')
            ->whereNotExists(static fn (QueryBuilder $later): \Illuminate\Contracts\Database\Query\Builder => $later->from('chat_messages as later')->whereColumn('later.thread_id', 'chat_messages.thread_id')
                ->whereColumn('later.id', '>', 'chat_messages.id')->where('later.role', '!=', 'system')->where('later.is_internal', false)))
            ->count();
    }

    /** @param Builder<ChatThread> $query */
    #[Scope]
    protected function ofPro(Builder $query, User $pro): void
    {
        $query->where(static fn (Builder $either): \Illuminate\Contracts\Database\Query\Builder => $either
            ->where(static fn (Builder $portal): \Illuminate\Contracts\Database\Query\Builder => $portal->where('is_ai_chat', false)->whereHas('participants', static fn (Builder $participant): \Illuminate\Contracts\Database\Query\Builder => $participant->where('user_id', $pro->id)))
            ->orWhere(static fn (Builder $sms): \Illuminate\Contracts\Database\Query\Builder => $sms->where('origin_type', 'sms')
                ->whereHas('metas', static fn (Builder $meta): \Illuminate\Contracts\Database\Query\Builder => $meta->where('key', 'sms_contractor_user_id')->where('value', (string) $pro->id))
                ->whereDoesntHave('metas', static fn (Builder $meta): \Illuminate\Contracts\Database\Query\Builder => $meta->where('key', 'sms_is_self'))));
    }

    /**
     * The one the last message went to first, with `last_activity_at` and `unread` (a customer's message the pro has not
     * opened). A conversation nobody wrote in yet goes last: it sat above texts waiting for an answer.
     *
     * @param  Builder<ChatThread>  $query
     */
    #[Scope]
    protected function newestFirstFor(Builder $query, User $pro): void
    {
        $query->ofPro($pro)
            ->addSelect(['last_activity_at' => static fn (QueryBuilder $last): \Illuminate\Contracts\Database\Query\Builder => $last->from('chat_messages')->selectRaw('max(chat_messages.created_at)')
                ->whereColumn('chat_messages.thread_id', 'chat_threads.id')->where('chat_messages.role', '!=', 'system')->where('chat_messages.is_internal', false)])
            ->withExists(['messages as unread' => static fn (Builder $message): \Illuminate\Contracts\Database\Query\Builder => self::theCustomers($message, $pro)
                ->whereNotExists(static fn (QueryBuilder $read): \Illuminate\Contracts\Database\Query\Builder => $read->from('chat_reads')->whereColumn('chat_reads.thread_id', 'chat_messages.thread_id')
                    ->where('chat_reads.user_id', $pro->id)->whereColumn('chat_reads.read_at', '>=', 'chat_messages.created_at'))])
            ->orderByRaw('last_activity_at IS NULL')->orderByDesc('last_activity_at')->orderByDesc('chat_threads.id');
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $message
     * @return Builder<TModel>
     */
    private static function theCustomers(Builder $message, User $pro): Builder
    {
        $message->getQuery()->where('chat_messages.role', 'user')->where('chat_messages.is_internal', false)
            ->where(static fn (QueryBuilder $who): \Illuminate\Contracts\Database\Query\Builder => $who->whereNull('chat_messages.user_id')->orWhere('chat_messages.user_id', '!=', $pro->id));

        return $message;
    }
}
