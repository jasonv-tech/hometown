<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * One inbox of a person, newest first. The pro's: chats about the jobs of their companies, direct messages and the texts
 * on their line. The customer's: chats about the jobs they booked, their own chats with Homie and direct messages, never
 * the texts on a line they own.
 */
final class ListInboxThreadsAction
{
    /** @return Collection<int, ChatThread> */
    public function execute(int $userId, string $surface): Collection
    {
        $threads = FindOwnThreadAction::query($userId)->where(static fn (Builder $inbox): \Illuminate\Contracts\Database\Query\Builder => $surface === 'contractor' ? self::pros($inbox, $userId) : self::customers($inbox, $userId));

        return $threads->with([
            'participants.user:id,first_name,last_name,profile_picture,phone',
            'metas',
            // The preview is the last real message: system rows drive Homie and are never shown.
            'messages' => static fn (Relation $message): Relation => $message->where('chat_messages.role', '!=', 'system')->latest()->limit(1),
            'appointment' => static fn (Relation $job): Relation => $job->select([
                'id', 'status', 'scheduled_at', 'user_id', 'company_id', 'customer_id', 'listing_id', 'price', 'price_min', 'price_max',
                'price_range', 'details', 'rating', 'service_title', 'service_address',
            ]),
            'appointment.customer.primaryAddress',
            'appointment.user:id,first_name,last_name,phone',
            'appointment.user.defaultAddress',
            'appointment.company:id,name,logo_url,owner_id',
            'appointment.listing:id,title',
        ])->latest('updated_at')->orderByDesc('id')->get();
    }

    /**
     * A pro's inbox: threads about their jobs, direct messages, and texts on their own line.
     *
     * @param  Builder<ChatThread>  $inbox  the threads the pro takes part in
     * @return Builder<ChatThread>
     */
    private static function pros(Builder $inbox, int $userId): Builder
    {
        $theirJobs = Appointment::query()->select('id')->whereIn('company_id', Company::query()->select('id')->where('owner_id', $userId));

        return $inbox->where(static fn (Builder $about): \Illuminate\Contracts\Database\Query\Builder => self::aboutJobs($about, $theirJobs))
            ->orWhere('origin_type', 'dm')
            ->orWhere(static fn (Builder $sms): \Illuminate\Contracts\Database\Query\Builder => $sms->where('origin_type', 'sms')->whereIn('id', FindOwnThreadAction::onTheLineOf($userId)));
    }

    /**
     * A customer's inbox: threads about what they booked, outside texts, and their chats with Homie.
     *
     * @param  Builder<ChatThread>  $inbox  the threads the customer takes part in
     * @return Builder<ChatThread>
     */
    private static function customers(Builder $inbox, int $userId): Builder
    {
        $booked = Appointment::query()->select('id')->where('user_id', $userId);

        return $inbox->where(static fn (Builder $about): \Illuminate\Contracts\Database\Query\Builder => self::aboutJobs($about, $booked)->where('origin_type', '!=', 'sms'))
            ->orWhere(static fn (Builder $homie): \Illuminate\Contracts\Database\Query\Builder => $homie->where('is_ai_chat', true)->whereNull('appointment_id')
                ->where(static fn (Builder $inApp): \Illuminate\Contracts\Database\Query\Builder => $inApp->whereNull('origin_type')->orWhere('origin_type', '!=', 'sms')))
            ->orWhere('origin_type', 'dm');
    }

    /**
     * Chats between people about one of these jobs; Homie's chats are listed on their own.
     *
     * @param  Builder<ChatThread>  $about
     * @param  Builder<Appointment>  $jobs
     * @return Builder<ChatThread>
     */
    private static function aboutJobs(Builder $about, Builder $jobs): Builder
    {
        return $about->where('is_ai_chat', false)->whereIn('appointment_id', $jobs);
    }
}
