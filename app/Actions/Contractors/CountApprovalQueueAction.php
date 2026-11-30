<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

final readonly class CountApprovalQueueAction
{
    public function __construct(
        private ListApprovalQueueAction $listApprovalQueueAction,
        private CheckReadyForApprovalAction $checkReadyForApprovalAction,
    ) {}

    /** @return array{ready: int, missing: int} */
    public function execute(): array
    {
        $rows = $this->listApprovalQueueAction->execute();
        $ready = $rows->filter(fn (array $row): bool => $this->checkReadyForApprovalAction->execute($row))->count();

        return ['ready' => $ready, 'missing' => $rows->count() - $ready];
    }
}
