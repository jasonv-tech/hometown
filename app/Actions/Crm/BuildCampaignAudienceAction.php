<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Customer;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Collection;

final readonly class BuildCampaignAudienceAction
{
    public function execute(Campaign $campaign): int
    {
        $filter = Typed::keyed($campaign->audience_filter);

        $query = Customer::where('company_id', $campaign->company_id);
        // The stages and tags the campaign was filtered by; one given alone counts as a list of one.
        $stages = $this->listOf($filter['lifecycle_stage'] ?? null);
        if ($stages !== []) {
            $query->whereIn('lifecycle_stage', $stages);
        }

        foreach ($this->listOf($filter['tags'] ?? null) as $tag) {
            $query->where('tags_text', 'like', '%'.Typed::string($tag).'%');
        }

        if ($campaign->channel->requiresEmail()) {
            $query->whereNotNull('email')->where('email_opt_in', true);
        }

        if ($campaign->channel->requiresSms()) {
            $query->whereNotNull('phone_e164')->where('sms_opt_in', true);
        }

        $count = 0;
        $query->select(['id', 'email', 'phone_e164'])->chunk(200, function (Collection $customers) use ($campaign, &$count): void {
            $rows = $customers->map(fn (Customer $c): array => [
                'campaign_id' => $campaign->id,
                'customer_id' => $c->id,
                'email' => $c->email,
                'phone_e164' => $c->phone_e164,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();

            CampaignRecipient::upsert(
                $rows,
                ['campaign_id', 'customer_id'],
                ['email', 'phone_e164', 'updated_at'],
            );

            $count += count($rows);
        });

        return $count;
    }

    /** @return array<mixed> the values given, one alone as a list of one, none when nothing was given */
    private function listOf(mixed $value): array
    {
        if (! Typed::given($value)) {
            return [];
        }

        return is_array($value) ? $value : [$value];
    }
}
