<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Auth\UserTwoFactor;
use App\Models\Concerns\AnswersForItsConduct;
use App\Models\Concerns\ConnectsGoogleCalendar;
use App\Models\Concerns\HasAContractorStanding;
use App\Models\Concerns\HasAddresses;
use App\Models\Concerns\HasASocialProfile;
use App\Models\Concerns\HasMetas;
use App\Models\Concerns\HoldsABackOfficeRole;
use App\Models\Concerns\HoldsAPlan;
use App\Models\Concerns\KeepsQuietHours;
use App\Models\Concerns\KnowsItsOwnAddresses;
use App\Models\Concerns\PlaysTheGame;
use App\Models\Concerns\SwitchesProfiles;
use App\Support\Phone;
use App\Support\PhoneShapes;
use App\Support\Typed;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Override;

/** @property-read bool $can_switch_profiles whether the account may switch between its customer and pro profiles */
class User extends Authenticatable
{
    use AnswersForItsConduct;
    use ConnectsGoogleCalendar;
    use HasAContractorStanding;
    use HasAddresses;
    use HasApiTokens;
    use HasASocialProfile;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasMetas;
    use HoldsABackOfficeRole;
    use HoldsAPlan;
    use KeepsQuietHours;
    use KnowsItsOwnAddresses;
    use Notifiable;
    use PlaysTheGame;
    use SoftDeletes;
    use SwitchesProfiles;

    // The single approval flag of before the split; new code reads the account and verification statuses below.
    public const string CONTRACTOR_STATUS_PENDING = 'pending';

    public const string CONTRACTOR_STATUS_APPROVED = 'approved';

    public const string CONTRACTOR_STATUS_REJECTED = 'rejected';

    // The account status gates the pro's own CRM (network, referrals, quick schedule, quotes); active from sign-up.
    public const string CONTRACTOR_ACCOUNT_STATUS_ACTIVE = 'active';

    public const string CONTRACTOR_ACCOUNT_STATUS_SUSPENDED = 'suspended';

    // The verification status gates public matching: a pro signs up unverified and gets new customers once the team approves their documents.
    public const string CONTRACTOR_VERIFICATION_STATUS_UNVERIFIED = 'unverified';

    public const string CONTRACTOR_VERIFICATION_STATUS_UNDER_REVIEW = 'under_review';

    public const string CONTRACTOR_VERIFICATION_STATUS_VERIFIED = 'verified';

    public const string CONTRACTOR_VERIFICATION_STATUS_REJECTED = 'rejected';

    /** The old site's list (April 2021 to April 2025), imported on 25 Nov 2026 without a word sent to anyone. */
    public const string IMPORTED_FROM_OLD_SITE = 'old_site';

    /**
     * Why an account is left out of the numbers: Google's pre-launch robots and test accounts are left out of
     * everything; the team's own accounts and a person's second account are not signups or pros, but the work done
     * through them is real and counts.
     */
    public const array LEFT_OUT_REASONS = ['robot', 'test', 'team', 'duplicate'];

    /** The reasons whose accounts did no real work either. */
    public const array NOT_REAL_ACCOUNTS = ['robot', 'test'];

    /**
     * Every role that grants back-office access. A user can carry a role on the legacy `role` column or through the roles
     * pivot, so both checks in isAdmin() read this one list and a staff role on the legacy column only still gets in.
     */
    public const array BACKOFFICE_ROLES = [
        'admin', 'super_admin', 'sales_rep',
        'support', 'listings_manager', 'appointments_manager',
    ];

    protected $fillable = [
        'first_name', 'last_name', 'email', 'email_verified_at', 'password', 'phone',
        'language', 'timezone', 'country',
        'quiet_hours_enabled', 'quiet_start', 'quiet_end', 'quiet_follows_hours',
        'email_notifications', 'sms_notifications',
        'notify_email_for_updates', 'notify_sms_for_updates',
        'is_contractor', 'contractor_status', 'contractor_reviewed_at',
        'contractor_reviewed_by', 'contractor_rejection_reason',
        'contractor_account_status', 'contractor_verification_status',
        'verification_submitted_at', 'verification_reviewed_at',
        'verification_reviewed_by', 'verification_rejection_reason',
        'is_dual_profile', 'active_profile',
        'portal_v2_enabled',
        'is_active', 'joined_at', 'profile_picture', 'role',
        'google_id', 'apple_sub',
        'app_entitlements', 'app_tier1_active', 'app_tier2_active',
        'app_tier1_free_until', 'app_tier2_free_until',
        'app_entitlements_synced_at',
        'referred_by', 'referral_credited_at',
    ];

    /**
     * Eloquent attribute defaults, applied when a model is instantiated. `contractor_status` defaults to 'pending' to
     * defend against the legacy migration default of 'approved' which let new contractors slip past the admin queue.
     * More in docs/internal/audit/User.md.
     */
    protected $attributes = [
        'contractor_status' => self::CONTRACTOR_STATUS_PENDING,
        'contractor_verification_status' => self::CONTRACTOR_VERIFICATION_STATUS_UNVERIFIED,
        'contractor_account_status' => self::CONTRACTOR_ACCOUNT_STATUS_ACTIVE,
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'deletion_token',
        'google_id',
        'apple_sub',
        'app_entitlements',
    ];

    protected $appends = ['can_switch_profiles', 'email_verified', 'avatar_url'];

    /**
     * Check if user has verified their email
     */
    #[Override]
    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Mark email as verified
     */
    #[Override]
    public function markEmailAsVerified(): bool
    {
        return $this->forceFill([
            'email_verified_at' => now(),
        ])->save();
    }

    /**
     * True when the stored email is a real, routable address, not a
     * placeholder like guest+5551234567@hometown.local.
     */
    public function hasDeliverableEmail(): bool
    {
        return filter_var((string) $this->email, FILTER_VALIDATE_EMAIL) !== false
            && ! str_ends_with(strtolower((string) $this->email), '.local');
    }

    /** What their notices go by: an address that can take mail, and email left on in Notifications. */
    public function hearsByEmail(): bool
    {
        return (bool) $this->email_notifications && $this->hasDeliverableEmail();
    }

    /** The reset link goes only to an address that can take mail; its email is set in AppServiceProvider. */
    #[Override]
    public function sendPasswordResetNotification($token): void
    {
        if ($this->hasDeliverableEmail()) {
            $this->notify(new ResetPassword($token));
        }
    }

    /** @return HasMany<Company, $this> */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'owner_id');
    }

    /** @return MorphOne<Address, $this> */
    public function defaultAddress(): MorphOne
    {
        return $this->morphOne(Address::class, 'addressable')->where('is_default', true);
    }

    /** @return HasMany<Bookmark, $this> */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /** @return HasMany<Notification, $this> */
    public function sentNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'sender_id');
    }

    /** @return HasMany<Notification, $this> */
    public function receivedNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'receiver_id');
    }

    /** @return HasOne<Company, $this> */
    public function company(): HasOne
    {
        return $this->hasOne(Company::class, 'owner_id');
    }

    /** @return HasOne<UserTwoFactor, $this> */
    public function twoFactor(): HasOne
    {
        return $this->hasOne(UserTwoFactor::class);
    }

    /** Signed up with Google or Apple: the password on file is random until the user sets one. */
    public function signsInWithProvider(): bool
    {
        return filled($this->google_id) || filled($this->apple_sub);
    }

    /** True once the user has confirmed an authenticator app with a first code. */
    public function hasTwoFactor(): bool
    {
        return $this->twoFactor?->confirmed_at !== null;
    }

    /**
     * Who a message is from, as its reader knows them: a pro writes as their
     * business, the name the customer booked; anyone else by their own name.
     * The bell, the email and the notices page all sign it this way.
     */
    public function nameAsSender(): string
    {
        return Typed::filled(trim(Typed::string($this->company?->name))) ?? Typed::filled(trim($this->first_name.' '.$this->last_name)) ?? 'Someone';
    }

    /** @return HasMany<TeamMember, $this> */
    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** The account behind a number however it was typed: the common shapes first, then its last ten digits anywhere. */
    public static function findByPhone(string $phone): ?self
    {
        $shapes = PhoneShapes::of($phone);
        if ($shapes === []) {
            return null;
        }

        $digits = (string) preg_replace('/\D+/', '', $shapes[0]);

        return self::query()->where(static function (Builder $query) use ($shapes, $digits): void {
            $query->whereIn('phone', $shapes);
            if (strlen($digits) >= 10) {
                $query->orWhere('phone', 'like', '%'.substr($digits, -10).'%');
            }
        })->first();
    }

    /** First and last name, or the email when the account has neither. */
    public function nameOrEmail(): string
    {
        return Typed::filled(trim(($this->first_name ?? '').' '.($this->last_name ?? ''))) ?? $this->email;
    }

    #[Override]
    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->movesTextsWithoutConsent()) {
                $user->sms_notifications = false;
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function email(): Attribute
    {
        return Attribute::make(set: static fn (mixed $value): array => ['email' => is_string($value) ? Typed::filled(strtolower(trim($value))) : $value]);
    }

    /**
     * Accessor for email_verified attribute (boolean for frontend)
     */
    /** @return Attribute<bool, never> */
    protected function emailVerified(): Attribute
    {
        return Attribute::make(get: fn (): bool => $this->hasVerifiedEmail());
    }

    /**
     * Where the picture is served: a stored file under the public disk, or an address already whole (a Google photo).
     *
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $picture = Typed::filled($this->profile_picture);
            if ($picture === null) {
                return null;
            }

            return preg_match('#^https?://#', $picture) === 1 ? $picture : Storage::disk('public')->url($picture);
        });
    }

    /**
     * An account keeps its number one way, however it was typed and whichever page
     * wrote it: +16015550143 for a US number (Phone::stored).
     */
    /** @return Attribute<string|null, string|null> */
    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => Phone::stored($value));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_contractor' => 'boolean',
            'quiet_hours_enabled' => 'boolean',
            'quiet_start' => 'integer',
            'quiet_follows_hours' => 'boolean',
            'quiet_end' => 'integer',
            'is_dual_profile' => 'boolean',
            'portal_v2_enabled' => 'boolean',
            'joined_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'contractor_reviewed_at' => 'datetime',
            'news_emails_stopped_at' => 'datetime',
            'verification_submitted_at' => 'datetime',
            'verification_reviewed_at' => 'datetime',
            'email_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'notify_email_for_updates' => 'boolean',
            'notify_sms_for_updates' => 'boolean',
            'app_entitlements' => 'array',
            'app_tier1_active' => 'boolean',
            'app_tier2_active' => 'boolean',
            'app_tier1_free_until' => 'datetime',
            'app_tier2_free_until' => 'datetime',
            'referral_credited_at' => 'datetime',
            'app_entitlements_synced_at' => 'datetime',
            'offer_exempt' => 'boolean',
            'capabilities_version' => 'integer',
        ];
    }

    /**
     * The people the numbers count: everyone but Google's pre-launch robots, test accounts and the team's own.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function counted(Builder $query): void
    {
        $query->whereNull('left_out_of_numbers');
    }

    /**
     * People whose first name, last name or email holds the text; blank text leaves the query as it is.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function searchedFor(Builder $query, string $text): void
    {
        $text = trim($text);
        if ($text === '') {
            return;
        }

        $query->where(static function (Builder $sub) use ($text): void {
            $sub->where('first_name', 'like', "%{$text}%")
                ->orWhere('last_name', 'like', "%{$text}%")
                ->orWhere('email', 'like', "%{$text}%");
        });
    }

    /**
     * Texts go to the account's number, with consent given for that number. A save that moves the number while texts
     * are on pauses them, whatever page or endpoint made it, unless the new number agreed first: Notifications and the
     * app's form record the consent before they save the number.
     */
    private function movesTextsWithoutConsent(): bool
    {
        if (! $this->isDirty('phone') || ! $this->sms_notifications) {
            return false;
        }

        $to = Phone::toE164((string) $this->phone);

        return $to !== Phone::toE164(Typed::string($this->getOriginal('phone')))
            && ($to === null || ! SmsConsent::where('user_id', $this->id)->where('phone_e164', $to)->whereNull('revoked_at')->exists());
    }
}
