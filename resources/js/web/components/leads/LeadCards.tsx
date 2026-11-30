import type { CSSProperties, ReactElement } from 'react';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Clock } from 'lucide-react';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';
import type { CrmLead } from '@/types/crm';
import { agePillClasses, COLUMNS, daysSince } from './board';

/** Name, service, how long it has waited and its score: what both cards show. */
function LeadSummary({ lead }: { lead: CrmLead }): ReactElement {
    const days = daysSince(lead.created_at);
    return (
        <>
            <div className="flex items-start justify-between gap-2">
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-semibold text-foreground">{lead.full_name}</p>
                    {lead.service_type && (
                        <p className="mt-0.5 truncate text-xs text-muted-foreground">{lead.service_type}</p>
                    )}
                </div>
                <span
                    className={cn(
                        'inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium',
                        agePillClasses(days, lead.status),
                    )}
                >
                    <Clock className="h-3 w-3" />
                    {days}d
                </span>
            </div>
            {lead.score != null && (
                <div className="mt-3 flex items-center justify-between text-[11px] text-muted-foreground">
                    <span>Score</span>
                    <span className="font-medium text-foreground tabular-nums">{lead.score}</span>
                </div>
            )}
        </>
    );
}

/** A card on the board, dragged between stages; the overlay copy follows the pointer. */
export function LeadCard({ lead, overlay = false }: { lead: CrmLead; overlay?: boolean }): ReactElement {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({
        id: lead.id,
        data: { type: 'lead', lead },
        disabled: overlay,
    });
    const style: CSSProperties = overlay
        ? {}
        : {
              transform: CSS.Transform.toString(transform),
              transition: transition ?? 'transform 200ms cubic-bezier(0.25, 1, 0.5, 1)',
              opacity: isDragging ? 0.35 : 1,
          };
    const drag = overlay ? {} : { ...attributes, ...listeners };
    return (
        <div
            ref={overlay ? undefined : setNodeRef}
            style={style}
            {...drag}
            className={cn(
                'rounded-md border border-border bg-card p-3 transition-colors',
                overlay
                    ? 'cursor-grabbing shadow-md ring-1 ring-ring/30'
                    : 'cursor-grab touch-none hover:border-foreground/30 active:cursor-grabbing',
            )}
            aria-label={`Lead: ${lead.full_name}`}
        >
            <LeadSummary lead={lead} />
        </div>
    );
}

/** On a phone there is no dragging: the stage is a menu under the card. */
export function MobileLeadCard({
    lead,
    onMove,
}: {
    lead: CrmLead;
    onMove: (leadId: number, toStatus: string) => void;
}): ReactElement {
    const labelId = `stage-${String(lead.id)}`;
    return (
        <div className="rounded-md border border-border bg-card p-3 transition-colors hover:border-foreground/30">
            <LeadSummary lead={lead} />
            <div className="mt-3 flex items-center justify-between gap-2">
                <span id={labelId} className="text-xs text-muted-foreground">
                    Stage
                </span>
                <Select
                    value={lead.status}
                    onValueChange={(to) => {
                        if (to !== lead.status) onMove(lead.id, to);
                    }}
                >
                    <SelectTrigger size="sm" className="w-36 text-xs" aria-labelledby={labelId}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {COLUMNS.map((c) => (
                            <SelectItem key={c.key} value={c.key} className="text-xs">
                                {c.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
        </div>
    );
}
