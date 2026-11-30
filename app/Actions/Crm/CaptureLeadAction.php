<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Enums\LeadStatus;
use App\Models\Lead;

final readonly class CaptureLeadAction
{
    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {}

    /** @param  array<string, mixed>  $data  the lead's contact, need and source, as the form or the assistant sent them */
    public function execute(array $data): Lead
    {
        $data['status'] ??= LeadStatus::New->value;
        $data['received_at'] ??= now();

        $lead = new Lead;
        $lead->fill($data)->save();

        $this->recordActivityAction->execute(
            kind: 'lead.captured',
            subject: $lead,
            companyId: $lead->company_id,
            summary: 'New lead: '.implode(', ', array_filter([collect([$lead->full_name, $lead->phone_e164, $lead->email])->first(static fn (?string $said): bool => $said !== null && $said !== ''), $lead->service_type], static fn (?string $part): bool => $part !== null && $part !== '')),
        );

        return $lead;
    }
}
