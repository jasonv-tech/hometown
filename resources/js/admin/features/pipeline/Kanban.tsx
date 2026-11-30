import type { ReactElement } from 'react';
import { Building2, CalendarDays, Clock, GripVertical, User } from 'lucide-react';
import { Badge } from '@/admin/ui/badge';
import { formatDate, formatMoney, formatRelative } from '@/admin/lib/formatters';
import { cn } from '@/admin/lib/cn';
import { STAGES, type DealEntry } from './pipeline';

function DealCard({ deal }: { deal: DealEntry }): ReactElement {
    const ageText = deal.created_at ? formatRelative(deal.created_at) : null;
    const customerName = deal.customer ? `${deal.customer.first_name} ${deal.customer.last_name}`.trim() : 'Unknown';

    return (
        <div className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] p-3 shadow-[var(--v2-shadow-xs)] transition-shadow hover:shadow-[var(--v2-shadow-sm)]">
            <div className="flex items-start gap-2">
                <GripVertical className="mt-0.5 size-3 shrink-0 text-[hsl(var(--v2-fg-subtle))]" />
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-medium text-[hsl(var(--v2-fg))]">{deal.title}</p>
                    <p className="mt-0.5 flex items-center gap-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                        <User className="size-2.5" /> {customerName}
                    </p>
                </div>
            </div>

            <div className="mt-2 flex items-center justify-between">
                <span className="text-xs font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                    {deal.value_cents ? formatMoney(deal.value_cents) : '—'}
                </span>
                {deal.company ? (
                    <span className="flex items-center gap-1 text-[10px] text-[hsl(var(--v2-fg-muted))]">
                        <Building2 className="size-2.5" /> {deal.company.name}
                    </span>
                ) : null}
            </div>

            <div className="mt-1.5 flex items-center justify-between gap-2">
                {deal.expected_close_date ? (
                    <span className="flex items-center gap-1 text-[10px] text-[hsl(var(--v2-fg-subtle))]">
                        <CalendarDays className="size-2.5" /> {formatDate(deal.expected_close_date, 'MMM d')}
                    </span>
                ) : ageText ? (
                    <span className="flex items-center gap-1 text-[10px] text-[hsl(var(--v2-fg-subtle))]">
                        <Clock className="size-2.5" /> {ageText}
                    </span>
                ) : (
                    <span />
                )}

                {deal.owner ? (
                    <span className="truncate text-[10px] font-medium text-[hsl(var(--v2-fg-muted))]">
                        {deal.owner.name}
                    </span>
                ) : null}
            </div>
        </div>
    );
}

/** The deals in each stage, in the order they came. */
function groupByStage(deals: DealEntry[]): Map<string, DealEntry[]> {
    const grouped = new Map<string, DealEntry[]>(STAGES.map((s) => [s.key, []]));
    for (const deal of deals) grouped.get(deal.stage)?.push(deal);
    return grouped;
}

export function KanbanBoard({
    deals,
    stageCounts,
}: {
    deals: DealEntry[];
    stageCounts: Record<string, number>;
}): ReactElement {
    const byStage = groupByStage(deals);
    return (
        <>
            <p className="mt-4 text-xs text-[hsl(var(--v2-fg-muted))] 2xl:hidden">
                {STAGES.length} stages. Scroll sideways to see them all.
            </p>
            <div className="-mx-1 mt-2 overflow-x-auto">
                <div
                    className="flex gap-3 px-1 pb-4"
                    style={{ minWidth: `${String(STAGES.length * 280 + (STAGES.length - 1) * 12)}px` }}
                >
                    {STAGES.map((s) => {
                        const stageDeals = byStage.get(s.key) ?? [];
                        const count = stageCounts[s.key] ?? 0;
                        return (
                            <div
                                key={s.key}
                                className={cn(
                                    'w-[280px] shrink-0 rounded-[var(--v2-radius-lg)] border border-t-[3px] bg-[hsl(var(--v2-surface-1))]',
                                    s.bgClass,
                                )}
                            >
                                <div className="flex items-center justify-between px-3 py-2.5">
                                    <div className="flex items-center gap-2">
                                        <span className="text-xs font-semibold text-[hsl(var(--v2-fg))]">
                                            {s.label}
                                        </span>
                                        <Badge tone={s.tone}>{count}</Badge>
                                    </div>
                                </div>
                                <div className="max-h-[500px] space-y-2 overflow-y-auto px-2 pb-3">
                                    {stageDeals.length === 0 ? (
                                        <p className="py-6 text-center text-xs text-[hsl(var(--v2-fg-subtle))]">
                                            No deals
                                        </p>
                                    ) : (
                                        stageDeals.map((deal) => <DealCard key={deal.id} deal={deal} />)
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </>
    );
}
