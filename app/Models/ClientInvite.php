<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InviteChannel;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Override;

class ClientInvite extends AbstractModel
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'inviter_user_id',
        'token', 'short_code', 'invite_url',
        'email', 'phone_e164', 'first_name',
        'prefilled_service_type', 'prefilled_description', 'prefilled_zipcode',
        'expected_customer_id',
        'expires_at', 'consumed_at', 'consumed_by_user_id', 'pending_user_id',
        'channel_sent', 'shared_to',
        'created_project_id', 'created_appointment_id', 'created_lead_id',
    ];

    public function isConsumed(): bool
    {
        return ! is_null($this->consumed_at);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast() && ! $this->isConsumed();
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function consumedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consumed_by_user_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function expectedCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'expected_customer_id');
    }

    /** @return BelongsTo<Project, $this> */
    public function createdProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'created_project_id');
    }

    /** @return BelongsTo<Appointment, $this> */
    public function createdAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'created_appointment_id');
    }

    /** @return BelongsTo<Lead, $this> */
    public function createdLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'created_lead_id');
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (ClientInvite $invite): void {
            if (($invite->token ?? '') === '') {
                $invite->token = Str::random(64);
            }

            if (($invite->short_code ?? '') === '') {
                $invite->short_code = strtoupper(Str::random(10));
            }

            if ($invite->expires_at === null) {
                $invite->expires_at = now()->addDays(30);
            }
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'channel_sent' => InviteChannel::class,
            'shared_to' => 'array',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
