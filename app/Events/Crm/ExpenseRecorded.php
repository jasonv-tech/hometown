<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\Expense;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class ExpenseRecorded
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Expense $expense,
    ) {}
}
