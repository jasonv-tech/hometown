<?php

declare(strict_types=1);

namespace App\Data\Platform;

/**
 * Who a Business API call acts for, taken from its credential and never from the payload: the pro, their
 * company, and what the key or token allows.
 */
final readonly class BusinessSubject
{
    /** @param list<string> $scopes */
    public function __construct(
        public int $userId,
        public int $companyId,
        public array $scopes,
        public string $credential,
        public ?int $apiKeyId = null,
        public ?string $oauthClientId = null,
        public ?int $installId = null,
    ) {}

    public function allows(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }
}
