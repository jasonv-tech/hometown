<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\UtcDateTime;
use App\Enums\CancellationReason;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCustomer;
use App\Models\Concerns\BelongsToDeal;
use App\Models\Concerns\BelongsToInvoice;
use App\Models\Concerns\BelongsToListing;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasActivities;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\InteractsWithMeta;
use App\Models\Concerns\KnowsWhereItIs;
use App\Models\Concerns\ReadsItsDay;
use App\Models\Concerns\SpeaksToTheCustomer;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Override;

class Appointment extends AbstractModel
{
    use BelongsToCompany;
    use BelongsToCustomer;
    use BelongsToDeal;
    use BelongsToInvoice;
    use BelongsToListing;
    use BelongsToUser;
    use HasActivities;
    use HasPublicId;
    use InteractsWithMeta;
    use KnowsWhereItIs;
    use ReadsItsDay;
    use SoftDeletes;
    use SpeaksToTheCustomer;

    public const string PUBLIC_ID_PREFIX = 'apt_';

    /** Booked for a day, whether the pro confirmed it yet or not. */
    public const array BOOKED = ['pending', 'scheduled', 'rescheduled'];

    /** Happening now, whatever the date says. */
    public const array UNDER_WAY = ['on_route', 'arrived', 'in_progress'];

    /** The pro gave what they charged when the job was done: the whole bill, not an estimate. */
    public const string META_PRICE_IS_FINAL = 'price_is_final';

    /** On a job handed to another pro: the text conversation its customer booked in, where they are told. */
    public const string META_HANDED_OVER_TEXTS = 'handed_over_texts';

    /** The conversation with Homie a job was booked in, kept for good once a hand-over lets it go. */
    public const string META_BOOKED_IN = 'booked_in_thread';

    /** On the calendar for a day: confirmed ("rescheduled" is a confirmed job moved to a new time). */
    private const array CONFIRMED = ['scheduled', 'rescheduled'];

    /** A ZIP closing an address, "39531" or "Biloxi, MS 39531-1234, USA". */
    private const string ZIP_AT_THE_END = '/\b(\d{5})(?:-\d{4})?(?:\s*,?\s*USA)?\s*$/i';

    protected $fillable = [
        'listing_id', 'listing_package_id', 'user_id', 'company_id', 'customer_id', 'price',
        'price_min', 'price_max', 'price_range',
        'details', 'ordered_at', 'scheduled_at', 'coupon_code',
        'contact_phone', 'time_estimate_minutes', 'funds_paid',
        'last_history_id', 'invoice_id', 'status', 'rating', 'review',
        'accepted_at', 'acceptance_expires_at',
        'stale_warnings_sent', 'stale_warning_last_at', 'cancellation_reason',
        'created_by_ai',
        'service_title', 'service_description', 'service_intent',
        'service_address',
    ];

    /**
     * A job is "passable" while it is still scheduled (not started) and the
     * contractor hasn't explicitly accepted it yet. Once accepted or moved
     * into on_route/in_progress/completed, the pass option disappears.
     */
    public function isPassable(): bool
    {
        return $this->status === 'scheduled' && $this->accepted_at === null;
    }

    public function isAwaitingAcceptance(): bool
    {
        return $this->isPassable();
    }

    /**
     * A job filed under the pro's own account: booked by text, or put on the
     * calendar by the pro. user_id is required, so the pro stands in for a
     * customer who has no account, and the customer is the CRM record.
     */
    public function isFiledUnderThePro(): bool
    {
        return $this->user_id !== null && $this->user_id === $this->company?->owner_id;
    }

    /**
     * The customer can rate it: the work was done, or the platform cancelled it because the pro never closed it, and the
     * customer can still say how it went.
     */
    public function canBeRated(): bool
    {
        $done = $this->status === 'completed'
            || ($this->status === 'cancelled' && $this->cancellation_reason === CancellationReason::LeftOpen);

        return $done && (($this->rating ?? 0) === 0);
    }

    /**
     * Whether the team can give it to another pro: a booking still ahead. A job done, called off, under way or past its
     * hour stays with the pro who had it.
     */
    public function canGoToAnotherPro(): bool
    {
        return in_array($this->status, self::BOOKED, true) && ! $this->isToClose();
    }

    /** Taken off the calendar because the visit didn't happen: never told as a cancellation. */
    public function didNotHappen(): bool
    {
        return $this->status === 'cancelled' && $this->cancellation_reason?->meansItDidNotHappen() === true;
    }

    /**
     * The platform cancelled it because it was left open, in the last 30 days: the pro can still say it was done. Pros
     * finish work and forget to close it; a job they did should not stay "cancelled" on their record.
     */
    public function canStillBeClosed(): bool
    {
        return $this->status === 'cancelled'
            && $this->cancellation_reason === CancellationReason::LeftOpen
            && $this->updated_at !== null
            && $this->updated_at->gt(now()->subDays(30));
    }

    /** The job's account is the app's placeholder for a customer who gave no email: nothing sent to it reaches anyone. */
    public function standsInForTheCustomer(): bool
    {
        return str_starts_with(strtolower((string) $this->user?->email), 'offplatform+');
    }

    public function priceIsFinal(): bool
    {
        return (bool) $this->getMeta(self::META_PRICE_IS_FINAL);
    }

    /**
     * A range the customer was quoted, not a price: Homie books at the low end of
     * its estimate, so the job has a figure while it is ahead, and that figure is
     * a placeholder until the pro says what they charged.
     */
    public function quotesOnlyAnEstimate(): bool
    {
        return ! $this->priceIsFinal()
            && $this->price_min !== null && $this->price_max !== null
            && (float) $this->price_max > (float) $this->price_min;
    }

    /**
     * The conversation with Homie that booked the job: the one it kept when a
     * hand-over let its texts go, or the one Homie stamped with it.
     */
    public function bookingThread(): ?ChatThread
    {
        $kept = Typed::int($this->getMeta(self::META_BOOKED_IN));

        return ($kept > 0 ? ChatThread::find($kept) : null)
            ?? ChatThread::where('appointment_id', $this->id)->where('is_ai_chat', true)->oldest('id')->first();
    }

    /** True when the client or contractor is a QA/test account. */
    public function isQaTest(): bool
    {
        $qa = array_map(static fn (mixed $email): string => strtolower(Typed::string($email)), Config::array('app.qa_emails', []));
        $emails = array_filter([strtolower(Typed::string($this->user?->email)), strtolower(Typed::string($this->company?->owner?->email))], static fn (string $email): bool => $email !== '');

        return $qa !== [] && array_intersect($emails, $qa) !== [];
    }

    /** @return BelongsTo<ListingPackage, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(ListingPackage::class);
    }

    /** @return HasMany<AppointmentHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(AppointmentHistory::class);
    }

    /**
     * The customer and the pro's conversation about this job; never the customer's chat with Homie.
     *
     * @return MorphOne<ChatThread, $this>
     */
    public function thread(): MorphOne
    {
        return $this->morphOne(ChatThread::class, 'origin')->where('is_ai_chat', false)->oldest('id');
    }

    /**
     * The pro's own record of the job in the app, when it came from there.
     *
     * @return HasOne<AppJob, $this>
     */
    public function appJob(): HasOne
    {
        return $this->hasOne(AppJob::class, 'appointment_id')->oldest('id');
    }

    /** @return MorphMany<CrmNote, $this> */
    public function crmNotes(): MorphMany
    {
        return $this->morphMany(CrmNote::class, 'subject');
    }

    /** @return MorphMany<CrmTask, $this> */
    public function crmTasks(): MorphMany
    {
        return $this->morphMany(CrmTask::class, 'subject');
    }

    /** One figure from now on: the estimate it replaces would show beside it everywhere. */
    public function setFinalPrice(float $price): void
    {
        $this->forceFill(['price' => round($price, 2), 'price_min' => null, 'price_max' => null, 'price_range' => null])->save();
        $this->setMeta(self::META_PRICE_IS_FINAL, '1');
    }

    /** Where this reader opens the job on the web; a list passes $readerIsTeam once instead of asking the roles table per row. */
    public function linkFor(User $reader, ?int $threadId = null, ?bool $readerIsTeam = null): string
    {
        if ($this->company?->owner_id === $reader->id) {
            return $threadId !== null ? url('/portal/contractor/messages?thread='.$threadId) : url('/portal/contractor/projects/'.$this->id);
        }

        return ($readerIsTeam ?? $reader->isAdmin()) ? url('/dashboard/v2/appointments/'.$this->id) : url('/portal/client/appointments/'.$this->id);
    }

    /**
     * Loads what customerLabel() and the rule for who hears about a job read, and the listing a title falls back to.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withWhoItIsFor(Builder $query): void
    {
        $query->with([
            'user:id,first_name,last_name,email,phone,email_notifications,sms_notifications',
            'customer:id,first_name,last_name,email,phone_e164',
            'company:id,owner_id',
            'listing:id,title',
            // The pro's own record of a customer booked from the app: customerLabel() reads it.
            'appJob.customer',
        ]);
    }

    /**
     * The service name to display everywhere (cards, calendars, emails). Prefers the appointment's own service_title
     * (set by the AI / contractor, the most specific), falling back to the generic listing title. More in
     * docs/internal/audit/Appointment.md.
     *
     * @return Attribute<string|null, never>
     */
    protected function displayServiceTitle(): Attribute
    {
        return Attribute::make(get: fn (): ?string => Typed::filled($this->service_title) ?? $this->listing?->title);
    }

    /**
     * Homie keeps the customer's own words, and some start in lowercase: a title starts with a capital.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function serviceTitle(): Attribute
    {
        return Attribute::make(set: static function (?string $value): array {
            $value = $value === null ? null : trim($value);

            return ['service_title' => $value !== null && $value !== '' ? Str::ucfirst($value) : $value];
        });
    }

    /**
     * Booked by this person as a customer. A job filed under a pro's own account
     * is that pro's business, not an appointment they booked, even when they
     * look at the customer side of the portal.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function bookedBy(Builder $query, int $userId): void
    {
        $query->where('appointments.user_id', $userId)
            ->whereNotIn('appointments.company_id', Company::where('owner_id', $userId)->select('id'));
    }

    /**
     * The rows canBeRated() says yes to: done, or cancelled by the platform because nobody closed it, and not rated yet.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function awaitingARating(Builder $query): void
    {
        $query->where(static fn (QueryBuilder $q): QueryBuilder => $q->where('status', 'completed')
            ->orWhere(static fn (QueryBuilder $left): QueryBuilder => $left->where('status', 'cancelled')->where('cancellation_reason', CancellationReason::LeftOpen)))
            ->where(static fn (QueryBuilder $q): QueryBuilder => $q->whereNull('rating')->orWhere('rating', 0));
    }

    /**
     * Exclude bookings tied to a QA/test account (by client, owner or contact).
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function excludeQa(Builder $query): void
    {
        $qa = (array) config('app.qa_emails', []);

        $query->whereDoesntHave('user', fn (QueryBuilder $u): QueryBuilder => $u->whereIn('email', $qa))
            ->whereDoesntHave('company.owner', fn (QueryBuilder $o): QueryBuilder => $o->whereIn('email', $qa));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'ordered_at' => 'datetime',
            'scheduled_at' => UtcDateTime::class,
            'accepted_at' => 'datetime',
            'acceptance_expires_at' => 'datetime',
            'stale_warning_last_at' => 'datetime',
            'reminder_day_sent_at' => 'datetime',
            'reminder_hour_sent_at' => 'datetime',
            'review_reminder_sent_at' => 'datetime',
            'deleted_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'rated_at' => 'datetime',
            'price_min' => 'decimal:2',
            'price_max' => 'decimal:2',
            'stale_warnings_sent' => 'integer',
            'created_by_ai' => 'boolean',
            'cancellation_reason' => CancellationReason::class,
        ];
    }
}
