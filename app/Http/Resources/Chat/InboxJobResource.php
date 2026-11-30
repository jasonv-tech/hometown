<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The job a conversation is about, as the inbox card shows it. On SMS the client is the CRM customer the thread names,
 * never the pro who owns the line, and the card carries every job of that customer, soonest first.
 */
final class InboxJobResource
{
    private const array CLOSED = ['cancelled', 'completed', 'declined', '3', '5', '6'];

    /** @return array{appointment: array<string, mixed>, appointments?: list<array<string, mixed>>} */
    public static function of(ChatThread $thread, Appointment $job, InboxPrefetch $prefetch): array
    {
        $self = $thread->origin_type === 'sms' && ! in_array($thread->metaText('sms_is_self'), ['', '0'], true);
        $smsClient = $thread->origin_type === 'sms' && ! $self ? $prefetch->smsCustomers[$thread->metaId('sms_customer_id')] ?? null : null;
        [$name, $address] = self::client($job, $smsClient);
        $card = ['appointment' => self::row($job, $name, self::filled($job->service_address) ?? $address, [
            'provider_avatar' => self::company($job)?->logo_url,
            'contractor_thread_id' => $thread->is_ai_chat ? $prefetch->proThreads[$job->id] ?? null : null,
        ])];
        $all = $thread->origin_type === 'sms' && ($smsClient instanceof Customer || $self) ? self::carousel($job, $smsClient, $name, $address) : [];

        return $all === [] ? $card : [...$card, 'appointments' => $all];
    }

    /**
     * Every job on the thread's scope, open ones first and soonest first, finished ones from the last 30 days dimmed:
     * a customer's thread shows that customer's, the owner's own thread the whole company's.
     *
     * @return list<array<string, mixed>>
     */
    private static function carousel(Appointment $job, ?Customer $smsClient, string $name, ?string $address): array
    {
        $jobs = Appointment::query()->with(['company:id,name,logo_url', 'listing:id,title', 'customer.primaryAddress'])
            ->when($smsClient instanceof Customer, static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->where('customer_id', $smsClient?->id))
            ->when($job->company_id !== null, static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->where('company_id', $job->company_id))
            ->where(static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->whereNotIn('status', self::CLOSED)->orWhere('scheduled_at', '>=', now()->subDays(30)))
            ->oldest('scheduled_at')->limit(12)->get();
        if ($jobs->count() < 2) {
            return [];
        }

        $rows = [];
        foreach ($jobs->sortBy(static fn (Appointment $one): string => (self::isClosed($one) ? '1_' : '0_').$one->scheduled_at?->timestamp) as $one) {
            $rows[] = self::carouselRow($one, $smsClient, $name, $address);
        }

        return $rows;
    }

    /** @return array<string, mixed> one job of the carousel, named and placed by its own customer when it has one */
    private static function carouselRow(Appointment $one, ?Customer $smsClient, string $name, ?string $address): array
    {
        $customer = $one->getRelationValue('customer');
        $client = $customer instanceof Customer ? $customer : $smsClient;
        $rowName = $client instanceof Customer ? self::nameOf($client->first_name, $client->last_name) : '';

        return self::row($one, $rowName === '' ? $name : $rowName, self::filled($one->service_address) ?? self::addressOf($client) ?? $address);
    }

    /**
     * Who the job is for and where: the CRM customer, or on SMS the texting one, else the account that booked it.
     *
     * @return array{0: string, 1: string|null}
     */
    private static function client(Appointment $job, ?Customer $smsClient): array
    {
        $customer = $job->getRelationValue('customer');
        $client = $customer instanceof Customer ? $customer : $smsClient;
        if ($client instanceof Customer) {
            return [self::nameOf($client->first_name, $client->last_name), AddressLine::of($client->getRelationValue('primaryAddress'))];
        }

        $booker = $job->getRelationValue('user');

        return $booker instanceof User ? [self::nameOf($booker->first_name, $booker->last_name), AddressLine::of($booker->getRelationValue('defaultAddress'))] : ['', null];
    }

    private static function addressOf(?Customer $client): ?string
    {
        return $client instanceof Customer ? self::filled(AddressLine::of($client->getRelationValue('primaryAddress'))) : null;
    }

    /**
     * @param  array<string, mixed>  $card  what only the conversation's own job carries, in the place the app has always read it
     * @return array<string, mixed>
     */
    private static function row(Appointment $job, string $name, ?string $address, array $card = []): array
    {
        $listing = $job->getRelationValue('listing');

        return [
            'id' => $job->id,
            'status' => $job->status,
            'scheduled_at' => $job->scheduled_at,
            'client_name' => $name,
            'address' => $address,
            'provider_name' => self::company($job)?->name,
            ...$card,
            // The job's own title, set by Homie or the pro, before the listing's general one.
            'service_type' => $job->service_title ?? ($listing instanceof Listing ? $listing->title : null),
            'price_min' => $job->price_min,
            'price_max' => $job->price_max,
            'price_range' => $job->price_range ?? $job->display_price,
            'is_closed' => self::isClosed($job),
        ];
    }

    private static function company(Appointment $job): ?Company
    {
        $company = $job->getRelationValue('company');

        return $company instanceof Company ? $company : null;
    }

    private static function isClosed(Appointment $job): bool
    {
        return in_array(is_scalar($job->status) ? (string) $job->status : '', self::CLOSED, true);
    }

    private static function nameOf(mixed $first, mixed $last): string
    {
        return trim((is_string($first) ? $first : '').' '.(is_string($last) ? $last : ''));
    }

    private static function filled(mixed $value): ?string
    {
        return is_string($value) && $value !== '' && $value !== '0' ? $value : null;
    }
}
