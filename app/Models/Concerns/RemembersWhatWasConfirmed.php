<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ChatMessage;
use App\Support\Typed;

/** A conversation's last context sync: what it holds, and the facts in it the assistant must not ask for again. */
trait RemembersWhatWasConfirmed
{
    /** The last context sync saved on the conversation, which the next turns and the booking are built from. */
    public function lastSync(): ?ChatMessage
    {
        return $this->messages()->where('role', 'system')->where('content', 'SYSTEM EVENT: Context sync')->orderByDesc('id')->first();
    }

    /** @return array<string, mixed>|null the context the last sync saved, or null when none was */
    public function savedContext(): ?array
    {
        $context = data_get($this->lastSync()?->metadata, 'tool_context');

        return is_array($context) ? Typed::keyed($context) : null;
    }

    /** @return array<string, mixed> */
    public function latestContext(): array
    {
        return $this->savedContext() ?? [];
    }

    /** @return array<string, array{value: string, confirmed_at: mixed, source: string, message_id: int}> */
    public function confirmedFacts(): array
    {
        $sync = $this->lastSync();
        if ($sync === null) {
            return [];
        }

        $context = data_get($sync->metadata, 'tool_context');
        $tags = data_get($context, 'possible_tags');
        $materials = data_get($context, 'materials_provided');
        $values = array_filter([
            'address' => Typed::filled(data_get($context, 'address.address_line')),
            'service_type' => is_array($tags) ? Typed::filled(implode(', ', array_map(Typed::string(...), $tags))) : Typed::filled($tags),
            'ceiling_height' => Typed::filled(data_get($context, 'ceiling_height')),
            'materials_provided' => $materials !== null ? (in_array($materials, [false, 0, '', '0', []], true) ? 'No' : 'Yes') : null,
            'preferred_contractor' => Typed::filled(data_get($context, 'selected_option.company_name')),
            'budget' => Typed::filled(data_get($context, 'price')),
        ], static fn (?string $value): bool => $value !== null);

        return array_map(static fn (string $value): array => ['value' => $value, 'confirmed_at' => $sync->created_at, 'source' => 'context_sync', 'message_id' => $sync->id], $values);
    }
}
