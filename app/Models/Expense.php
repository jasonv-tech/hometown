<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasSubject;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class Expense extends AbstractModel
{
    use BelongsToCompany;
    use HasSubject;

    protected $fillable = [
        'company_id', 'category_id',
        'subject_type', 'subject_id',
        'amount_cents', 'currency', 'occurred_on',
        'vendor', 'receipt_path', 'notes',
        'recorded_by_user_id',
    ];

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
        ];
    }
}
