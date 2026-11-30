<?php

declare(strict_types=1);

namespace App\Data\Calls;

use App\Support\Typed;

/**
 * Read-only snapshot of the in-progress Call Panel state passed to services
 * (copilot, quoter, commit). Intentionally thin and serializable.
 */
final readonly class CallSnapshot
{
    public function __construct(
        public ?string $phoneE164,
        public ?int $customerUserId,
        public ?string $customerName,
        public ?string $zipcode,
        public ?string $serviceType,
        public ?string $description,
        public ?string $contactName,
        public ?int $contractorsInZone = null,
        public ?string $suggestedContractorName = null,
        public ?string $nextSlotIso = null,
        public ?int $priceLow = null,
        public ?int $priceHigh = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            phoneE164: Typed::stringOrNull($data['phone_e164'] ?? null),
            customerUserId: Typed::intOrNull($data['customer_user_id'] ?? null),
            customerName: Typed::stringOrNull($data['customer_name'] ?? null),
            zipcode: Typed::stringOrNull($data['zipcode'] ?? null),
            serviceType: Typed::stringOrNull($data['service_type'] ?? null),
            description: Typed::stringOrNull($data['description'] ?? null),
            contactName: Typed::stringOrNull($data['contact_name'] ?? null),
            contractorsInZone: Typed::intOrNull($data['contractors_in_zone'] ?? null),
            suggestedContractorName: Typed::stringOrNull($data['suggested_contractor_name'] ?? null),
            nextSlotIso: Typed::stringOrNull($data['next_slot'] ?? null),
            priceLow: Typed::intOrNull($data['price_low'] ?? null),
            priceHigh: Typed::intOrNull($data['price_high'] ?? null),
        );
    }

    /**
     * @return array<string, string|int|null>
     */
    public function toArray(): array
    {
        return [
            'phone_e164' => $this->phoneE164,
            'customer_user_id' => $this->customerUserId,
            'customer_name' => $this->customerName,
            'zipcode' => $this->zipcode,
            'service_type' => $this->serviceType,
            'description' => $this->description,
            'contact_name' => $this->contactName,
            'contractors_in_zone' => $this->contractorsInZone,
            'suggested_contractor_name' => $this->suggestedContractorName,
            'next_slot' => $this->nextSlotIso,
            'price_low' => $this->priceLow,
            'price_high' => $this->priceHigh,
        ];
    }
}
