import type { ReactElement, ReactNode } from 'react';
import { ArrowUpRight, Lightbulb } from 'lucide-react';
import { cn } from '@/lib/utils';
import { ICON_MAP, statusColors, type RichCard } from './assistantData';

function StatCard({ card, icon }: { card: RichCard; icon: ReactNode }): ReactElement {
    return (
        <div className="flex items-center gap-3 rounded-xl border border-border bg-background p-3">
            {icon ? (
                <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-muted text-foreground">
                    {icon}
                </div>
            ) : null}
            <div>
                <p className="text-xs text-muted-foreground">{card.title}</p>
                <p className="text-lg font-semibold text-foreground tabular-nums">{card.value}</p>
            </div>
        </div>
    );
}

function TipCard({ card }: { card: RichCard }): ReactElement {
    return (
        <div className="rounded-xl border-l-2 border-warning bg-muted p-3">
            <div className="flex items-start gap-2">
                <Lightbulb className="mt-0.5 h-4 w-4 shrink-0 text-warning-ink" />
                <div>
                    <p className="text-sm font-medium text-foreground">{card.title}</p>
                    {card.subtitle ? <p className="mt-0.5 text-xs text-muted-foreground">{card.subtitle}</p> : null}
                </div>
            </div>
        </div>
    );
}

/** The value, or the status as a pill, and an arrow when the card opens a page. */
function RowEnd({ card }: { card: RichCard }): ReactElement {
    return (
        <div className="flex shrink-0 items-center gap-2">
            {card.value && !card.status ? (
                <span className="text-sm font-semibold text-foreground tabular-nums">{card.value}</span>
            ) : null}
            {card.status ? (
                <span
                    className={cn(
                        'rounded-full px-2 py-0.5 text-[10px] font-medium',
                        statusColors[card.status] ?? 'bg-muted text-muted-foreground',
                    )}
                >
                    {card.status.replace(/_/g, ' ')}
                </span>
            ) : null}
            {card.href ? <ArrowUpRight className="h-3.5 w-3.5 text-muted-foreground" /> : null}
        </div>
    );
}

function RowCard({ card, icon }: { card: RichCard; icon: ReactNode }): ReactElement {
    const body = (
        <>
            {icon ? (
                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                    {icon}
                </div>
            ) : null}
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium text-foreground">{card.title}</p>
                {card.subtitle ? <p className="truncate text-xs text-muted-foreground">{card.subtitle}</p> : null}
            </div>
            <RowEnd card={card} />
        </>
    );
    const look = 'flex items-center gap-3 rounded-xl border border-border bg-background p-3 transition-colors';
    return card.href ? (
        <a href={card.href} className={cn(look, 'cursor-pointer hover:border-foreground/25 hover:bg-muted')}>
            {body}
        </a>
    ) : (
        <div className={look}>{body}</div>
    );
}

/** One card the assistant sent: a number, a tip, or a row that opens a job, customer or invoice. */
export function RichCardView({ card }: { card: RichCard }): ReactElement {
    const icon = card.icon_name ? ICON_MAP[card.icon_name] : null;
    if (card.type === 'stat') return <StatCard card={card} icon={icon} />;
    if (card.type === 'tip') return <TipCard card={card} />;
    return <RowCard card={card} icon={icon} />;
}
