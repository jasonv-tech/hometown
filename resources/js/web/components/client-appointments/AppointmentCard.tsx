import type { ReactElement } from 'react';
import { CalendarClock, Star, ChevronRight } from 'lucide-react';
import { IconStarFilled } from '@tabler/icons-react';
import { motion } from 'framer-motion';
import { listItem } from '@/lib/motion';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { formatAppointmentTime, formatJobPrice } from '@/lib/formatters';
import { cn } from '@/lib/utils';

export interface AppointmentLite {
    id: number;
    status: string;
    scheduled_at: string | null;
    price: number | string | null;
    price_min?: number | null;
    price_max?: number | null;
    rating?: number | null;
    /** Taken off the calendar because the visit didn't happen. */
    did_not_happen?: boolean;
    title?: string | null;
    company?: { id: number; name: string; logo_url: string | null } | null;
}

export interface Stats {
    active: number;
    past_due?: number;
    completed: number;
    cancelled: number;
    total: number;
    unreviewed: number;
}

const statusAccent: Record<string, string> = {
    scheduled: 'border-l-info',
    on_route: 'border-l-info',
    'on-route': 'border-l-info',
    arrived: 'border-l-primary',
    in_progress: 'border-l-warning',
    'in-progress': 'border-l-warning',
    completed: 'border-l-success',
    cancelled: 'border-l-destructive',
    canceled: 'border-l-destructive',
    // The same amber as its pill.
    rescheduled: 'border-l-warning',
};

function getAccent(status: string): string {
    return statusAccent[status.toLowerCase().replace(/\s+/g, '_')] ?? 'border-l-primary';
}

/** The pro, the service or the status holds what was typed. */
export function matchesSearch(a: AppointmentLite, q: string): boolean {
    return !q || [a.company?.name, a.title, a.status].some((s) => (s ?? '').toLowerCase().includes(q));
}

function CardStatus({ a, waiting }: { a: AppointmentLite; waiting: boolean }): ReactElement {
    if (waiting) return <StatusBadge status="past_due" label="Waiting for your pro" size="sm" />;
    if (a.did_not_happen) return <StatusBadge status="cancelled" label="Didn’t happen" size="sm" />;
    return <StatusBadge status={a.status} size="sm" />;
}

function MetaRow({ a }: { a: AppointmentLite }): ReactElement {
    const price = formatJobPrice(a.price != null ? Number(a.price) : null, a.price_min, a.price_max);
    return (
        <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
            {a.scheduled_at ? (
                <span className="inline-flex items-center gap-1">
                    <CalendarClock className="h-3.5 w-3.5" />
                    {formatAppointmentTime(a.scheduled_at)}
                </span>
            ) : null}
            {price ? <span className="tabular-nums">{price}</span> : null}
            {a.rating != null ? (
                <span className="inline-flex items-center gap-1 text-warning-ink">
                    <IconStarFilled className="h-3.5 w-3.5" />
                    {a.rating}/5
                </span>
            ) : null}
        </div>
    );
}

function ReviewTag(): ReactElement {
    return (
        <span className="inline-flex items-center gap-1 rounded-full border border-border bg-muted px-2 py-0.5 text-[11px] font-medium text-warning-ink">
            <Star className="h-3 w-3" />
            Leave a review
        </span>
    );
}

export function AppointmentCard({ a, waiting = false }: { a: AppointmentLite; waiting?: boolean }): ReactElement {
    const pro = a.company?.name ?? 'Your pro';

    return (
        <motion.a
            variants={listItem}
            href={`/portal/client/appointments/${String(a.id)}`}
            className={cn(
                'group block rounded-xl border border-l-4 border-border bg-card shadow-sm transition-all hover:border-border/80 hover:shadow-md',
                waiting ? 'border-l-warning' : getAccent(a.status),
            )}
        >
            <div className="flex items-start gap-4 p-5">
                {/* Company avatar */}
                <CompanyBadge name={pro} logoUrl={a.company?.logo_url} size="md" />

                {/* Main info. On a phone the badge goes under the name, which kept losing its end to it. */}
                <div className="min-w-0 flex-1">
                    <div className="flex flex-col items-start gap-1.5 sm:flex-row sm:justify-between sm:gap-2">
                        <h3 className="line-clamp-2 text-sm font-semibold break-words text-foreground">{pro}</h3>
                        <span className="shrink-0">
                            <CardStatus a={a} waiting={waiting} />
                        </span>
                    </div>
                    <p className="mt-0.5 truncate text-sm text-muted-foreground">{a.title ?? 'Service'}</p>

                    <MetaRow a={a} />
                </div>

                {/* Right side */}
                <div className="flex shrink-0 flex-col items-end gap-2">
                    {a.status === 'completed' && !a.rating ? <ReviewTag /> : null}
                    <ChevronRight className="h-4 w-4 text-muted-foreground transition-transform" aria-hidden />
                </div>
            </div>
        </motion.a>
    );
}
