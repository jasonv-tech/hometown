<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToInvoice;
use Illuminate\Database\Eloquent\Model;
use Override;

class InvoiceItem extends Model
{
    use BelongsToInvoice;

    protected $fillable = [
        'invoice_id',
        'description',
        'quantity',
        'unit_price',
        'amount',
        'sort_order',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }
}
