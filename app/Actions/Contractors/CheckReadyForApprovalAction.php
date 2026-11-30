<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

final readonly class CheckReadyForApprovalAction
{
    /** @param  array{missing: list<string>, id: string, ...}  $row */
    public function execute(array $row): bool
    {
        return $row['missing'] === [] && in_array($row['id'], ['approved', 'to_review'], true);
    }
}
