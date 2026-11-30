<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HoldsTheProsConversations;
use App\Models\Concerns\InteractsWithMeta;
use App\Models\Concerns\ReadsWhatTheCustomerTyped;
use App\Models\Concerns\RemembersWhatWasConfirmed;
use App\Models\Concerns\SpeaksForTheOwner;
use App\Support\ChatText;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class ChatThread extends AbstractModel
{
    use HasPublicId;
    use HoldsTheProsConversations;
    use InteractsWithMeta;
    use ReadsWhatTheCustomerTyped;
    use RemembersWhatWasConfirmed;
    use SoftDeletes;
    use SpeaksForTheOwner;

    public const string PUBLIC_ID_PREFIX = 'thr_';

    /** The browser session a guest thread's pricing stays under after sign-up. */
    public const string META_PRICING_TRACE = 'pricing_trace';

    protected $fillable = [
        'origin_type',
        'origin_id',
        'is_ai_chat',
        'ai_price_hint',
        'ai_budget',
        'appointment_id',
        // nuevo campo
        'is_ai_generating',
        // Guest session identifier
        'session_id',
        // Guest thread flag
        'is_guest',
        // Migration timestamp
        'migrated_at',
        'is_ai_active',
    ];

    // Relación con el origen (Appointment, Project, etc.)
    /** @return MorphTo<Model, $this> */
    public function origin(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    /** @return HasMany<ChatParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(ChatParticipant::class, 'thread_id');
    }

    /** @return HasMany<ChatMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'thread_id');
    }

    /**
     * The last thing someone said: never a system note or a private word with Homie.
     *
     * @return HasOne<ChatMessage, $this>
     */
    public function lastWord(): HasOne
    {
        return $this->hasOne(ChatMessage::class, 'thread_id')->ofMany(['id' => 'max'], static function (Builder $message): void {
            $message->getQuery()->where('role', '!=', 'system')->where('is_internal', false);
        });
    }

    /** @return HasMany<ChatRead, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(ChatRead::class, 'thread_id');
    }

    /** @return HasMany<ChatContext, $this> */
    public function contexts(): HasMany
    {
        return $this->hasMany(ChatContext::class, 'thread_id');
    }

    /**
     * What the assistant keeps about the thread, such as `sms_customer_id`.
     *
     * @return MorphMany<Meta, $this>
     */
    public function metas(): MorphMany
    {
        return $this->morphMany(Meta::class, 'metable');
    }

    /** The name PricingContext keeps this conversation's price under; it outlives signing up. */
    public function pricingTrace(): string
    {
        return Typed::filled($this->getMeta(self::META_PRICING_TRACE)) ?? $this->session_id ?? 'thread:'.$this->id;
    }

    /** The first person who joined the conversation. */
    public function mainUser(): ?User
    {
        return $this->participants()
            ->whereNotNull('user_id')
            ->orderBy('id')
            ->with('user')
            ->first()?->user;
    }

    public function markAiGenerating(bool $state): void
    {
        if ($state) {
            $this->increment('ai_generating_count');
            $this->is_ai_generating = true;
        } else {
            // Floored at zero in the query itself. More in docs/internal/audit/ChatThread.md.
            static::whereKey($this->getKey())
                ->where('ai_generating_count', '>', 0)
                ->decrement('ai_generating_count');
            $this->refresh();

            if ($this->ai_generating_count <= 0) {
                $this->ai_generating_count = 0;
                $this->is_ai_generating = false;
            }
        }

        $this->saveQuietly();
    }

    /** A website visitor's thread, created with their first message; never a text thread, whatever id is sent. */
    public static function forGuestSession(string $sessionId): self
    {
        return self::query()->firstOrCreate(['session_id' => $sessionId, 'is_guest' => true, 'origin_type' => null], ['is_ai_chat' => true]);
    }

    /** Where this reader opens the conversation on the web: the pro, the customer and the team each have their own place. */
    public function linkFor(User $reader, ?bool $readerIsTeam = null): string
    {
        $appointment = $this->appointment_id !== null ? $this->appointment : null;
        if ($appointment instanceof Appointment) {
            return $appointment->linkFor($reader, $this->id, $readerIsTeam);
        }

        // Texts to a pro's line are read only by the pro, whichever profile they last used.
        return $this->origin_type === 'sms' || (($reader->is_contractor === true) && $reader->active_profile === 'contractor')
            ? url('/portal/contractor/messages?thread='.$this->id)
            : url('/portal/chat/'.$this->id);
    }

    /**
     * The customer's number and the pro's line a text conversation is between, from its metas or, when it never saved
     * them, from its key "sms:{customer}|{line}".
     *
     * @return array{0: string, 1: string}
     */
    public function textPair(): array
    {
        $customer = $this->metaText('sms_customer_phone');
        $line = $this->metaText('sms_business_number');
        if (($customer === '' || $line === '') && preg_match('/^sms:(\+\d+)\|(\+\d+)$/', (string) $this->session_id, $key) === 1) {
            $customer = $customer !== '' ? $customer : $key[1];
            $line = $line !== '' ? $line : $key[2];
        }

        return [$customer, $line];
    }

    /** The customer of this text conversation turned off texts from its line. */
    public function textsOptedOut(): bool
    {
        [$customer, $line] = $this->textPair();

        return SmsOptOut::covers($customer, $line);
    }

    /** A conversation with the assistant is named by its service or what the customer first asked; one with a person by the other side. */
    public function nameFor(bool $asContractor, ?string $firstAsk): string
    {
        $job = $this->appointment;
        if ($this->is_ai_chat) {
            $title = $job?->display_service_title;

            return $title !== null && $title !== '' ? $title : ChatText::title($firstAsk);
        }

        if ($asContractor) {
            $client = $job?->user;

            return $client instanceof User ? trim($client->first_name.' '.$client->last_name) : 'Customer';
        }

        return $job?->company->name ?? 'Your pro';
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function guest(Builder $query): void
    {
        $query->where('is_guest', true);
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function authenticated(Builder $query): void
    {
        $query->where('is_guest', false);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_ai_chat' => 'boolean',
            'ai_budget' => 'decimal:2',
            'is_ai_generating' => 'boolean',
            'is_guest' => 'boolean',
            'migrated_at' => 'datetime',
        ];
    }
}
