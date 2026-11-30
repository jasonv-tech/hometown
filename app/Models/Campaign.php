<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CampaignChannel;
use App\Enums\CampaignStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCreatedBy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class Campaign extends AbstractModel
{
    use BelongsToCompany;
    use BelongsToCreatedBy;

    protected $fillable = [
        'company_id',
        'name',
        'channel',
        'email_template_id',
        'sms_template_id',
        'audience_filter',
        'status',
        'scheduled_at',
        'started_at',
        'finished_at',
        'count_sent',
        'created_by_user_id',
    ];

    /** @return BelongsTo<EmailTemplate, $this> */
    public function emailTemplate(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class);
    }

    /** @return BelongsTo<SmsTemplate, $this> */
    public function smsTemplate(): BelongsTo
    {
        return $this->belongsTo(SmsTemplate::class);
    }

    /** @return HasMany<CampaignRecipient, $this> */
    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    public function isDraft(): bool
    {
        return $this->status === CampaignStatus::Draft;
    }

    public function isSendable(): bool
    {
        return $this->status->canTransitionTo(CampaignStatus::Sending);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'channel' => CampaignChannel::class,
            'status' => CampaignStatus::class,
            'audience_filter' => 'array',
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
