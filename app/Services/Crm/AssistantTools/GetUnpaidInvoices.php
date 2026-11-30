<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Invoice;
use App\Support\Typed;
use Override;

class GetUnpaidInvoices extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $statusFilter = self::status($params);
        $limit = self::limit($params);

        $query = Invoice::where('company_id', $companyId)
            ->with(['customer:id,first_name,last_name']);

        // An unpaid invoice is an issued one; "sent" and "viewed" are how the model may still ask for it.
        $query->where('status', Invoice::STATUS_ISSUED);
        if ($statusFilter === 'overdue') {
            $query->where('due_at', '<', now());
        }

        $invoices = $query->orderByDesc('created_at')->limit(Typed::int($limit))->get();

        $totalDollars = $invoices->sum('total');

        return [
            'count' => $invoices->count(),
            'total' => '$'.number_format(Typed::float($totalDollars), 2),
            'total_dollars' => $totalDollars,
            'invoices' => $invoices->map(fn (Invoice $inv): array => [
                'id' => $inv->id,
                'number' => Typed::filled($inv->number) ?? "INV-{$inv->id}",
                'client_name' => (Typed::filled(trim(($inv->customer->first_name ?? '').' '.($inv->customer->last_name ?? ''))) ?? 'Client'),
                'amount' => '$'.number_format(Typed::float($inv->total ?? 0), 2),
                'status' => $inv->status,
                'due_at' => $inv->due_at?->toIso8601String(),
                'is_overdue' => ($inv->due_at !== null) && $inv->due_at->isPast(),
                'created_at' => $inv->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
