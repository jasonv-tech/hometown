import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { Check, Send, X } from 'lucide-react';
import type { Column } from '@/admin/patterns/data-table';
import { MissingList } from '@/admin/patterns/missing-list';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { cn } from '@/admin/lib/cn';
import { formatPhone, formatRelative } from '@/admin/lib/formatters';
import { ID_LABEL } from '@/admin/patterns/approval-question';
import type { Pending } from './types';

export interface QueueActions {
    remind: (c: Pending) => void;
    reject: (c: Pending) => void;
    approve: (c: Pending) => void;
}

/** The site promises no more than two pros per trade in an area: the count that promise is kept by. */
function TradeCoverageNote({ count }: { count: number }): ReactElement {
    const full = count >= 2;
    return (
        <p
            className={cn(
                'mt-1 w-full text-xs',
                full ? 'font-medium text-[hsl(var(--v2-warning-fg))]' : 'text-[hsl(var(--v2-fg-muted))]',
            )}
        >
            {count === 0
                ? 'No verified pro of this trade covers this area yet.'
                : `${String(count)} verified ${count === 1 ? 'pro' : 'pros'} of this trade already ${count === 1 ? 'covers' : 'cover'} this area${full ? '. The site promises no more than 2.' : '.'}`}
        </p>
    );
}

/** The same rule Approve applies, so the queue says who can be approved before anyone tries. */
function Readiness({ c }: { c: Pending }): ReactElement {
    if (c.missing.length > 0) {
        // In a sentence: "Missing: service area, ZIP code, trade", no item broken across lines.
        return (
            <div className="mt-1 text-xs text-[hsl(var(--v2-warning-fg))]">
                Missing: <MissingList items={c.missing} />
            </div>
        );
    }
    if (c.ready) {
        return <div className="mt-1 text-xs font-medium text-[hsl(var(--v2-success-fg))]">Ready to approve</div>;
    }
    return <div className="mt-1 text-xs text-[hsl(var(--v2-warning-fg))]">Waiting on their ID</div>;
}

function ContractorCell({ c }: { c: Pending }): ReactElement {
    return (
        <div className="min-w-0">
            <Link
                href={`/dashboard/v2/pending-contractors/${String(c.id)}`}
                className="font-medium text-[hsl(var(--v2-fg))] hover:underline"
            >
                {c.first_name} {c.last_name}
            </Link>
            <div className="mt-0.5 truncate text-xs text-[hsl(var(--v2-fg-muted))]">
                {c.email}
                {c.email_verified_at ? '' : ' (unverified)'}
            </div>
            {c.phone || c.company?.business_phone ? (
                <div className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                    {formatPhone(c.phone ?? c.company?.business_phone)}
                </div>
            ) : null}
        </div>
    );
}

function CompanyCell({ c }: { c: Pending }): ReactElement {
    if (!c.company) return <span className="text-[hsl(var(--v2-fg-muted))]">—</span>;
    return (
        <div className="min-w-0">
            <div className="font-medium text-[hsl(var(--v2-fg))]">{c.company.name}</div>
            {c.company.business_email ? (
                <div className="mt-0.5 truncate text-xs text-[hsl(var(--v2-fg-muted))]">{c.company.business_email}</div>
            ) : null}
            {c.company.website ? (
                <div className="mt-0.5 truncate text-xs text-[hsl(var(--v2-fg-muted))]">{c.company.website}</div>
            ) : null}
            <Readiness c={c} />
        </div>
    );
}

function LocationCell({ c }: { c: Pending }): ReactElement {
    if (!c.company) return <span className="text-[hsl(var(--v2-fg-muted))]">—</span>;
    const parts = [...new Set([c.company.service_area, c.company.zipcode].filter(Boolean) as string[])];
    if (parts.length === 0)
        return <span className="whitespace-nowrap text-[hsl(var(--v2-fg-muted))]">Not given yet</span>;
    return (
        <div className="min-w-0">
            <div className="text-sm text-[hsl(var(--v2-fg))]">{parts.join(' · ')}</div>
            {c.company.service_radius_km ? (
                <div className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                    Within {Math.round(c.company.service_radius_km * 0.621)} miles
                </div>
            ) : null}
        </div>
    );
}

function TradeCell({ c }: { c: Pending }): ReactElement {
    const primary = c.company?.primary_specialty;
    const hasPrimary = !!primary;
    const hasSpecialties = c.specialties.length > 0;
    const hasServices = c.services.length > 0;
    if (!hasPrimary && !hasSpecialties && !hasServices)
        return <span className="whitespace-nowrap text-[hsl(var(--v2-fg-muted))]">Not given yet</span>;
    return (
        <div className="flex max-w-[260px] flex-wrap items-center gap-1">
            {primary ? <Badge tone="info">{primary}</Badge> : null}
            {c.specialties.map((s) => (
                <Badge key={s} tone="neutral">
                    {s}
                </Badge>
            ))}
            {hasServices ? (
                <span className="text-xs text-[hsl(var(--v2-fg-muted))]">
                    · {c.services_count} listing{c.services_count === 1 ? '' : 's'}
                </span>
            ) : null}
            {hasPrimary ? <TradeCoverageNote count={c.trade_coverage} /> : null}
        </div>
    );
}

function IdCell({ c }: { c: Pending }): ReactElement {
    const id = ID_LABEL[c.id_status];
    const badge = <Badge tone={id.tone}>{id.label}</Badge>;
    // The row opens the pro; the badge opens the ID itself, in a new tab.
    return c.id_url ? (
        <a
            href={c.id_url}
            target="_blank"
            rel="noreferrer"
            className="whitespace-nowrap"
            aria-label={`${id.label}: open ${c.first_name}'s ID`}
        >
            {badge}
        </a>
    ) : (
        <span className="whitespace-nowrap">{badge}</span>
    );
}

function ActionsCell({ c, actions }: { c: Pending; actions: QueueActions }): ReactElement {
    return (
        <div className="flex justify-end gap-2">
            <Button
                size="sm"
                variant="ghost"
                onClick={() => {
                    actions.remind(c);
                }}
            >
                <Send className="size-3.5" /> Remind
            </Button>
            <Button
                size="sm"
                variant="outline"
                onClick={() => {
                    actions.reject(c);
                }}
            >
                <X className="size-3.5" /> Reject
            </Button>
            {/* Filled only when the rule says yes; otherwise it asks, and says what is missing. */}
            <Button
                size="sm"
                variant={c.ready ? 'primary' : 'outline'}
                onClick={() => {
                    actions.approve(c);
                }}
            >
                <Check className="size-3.5" /> Approve
            </Button>
        </div>
    );
}

export function columnsFor(actions: QueueActions): Column<Pending>[] {
    return [
        { key: 'name', header: 'Contractor', render: (c) => <ContractorCell c={c} /> },
        { key: 'company', header: 'Company', render: (c) => <CompanyCell c={c} /> },
        { key: 'location', header: 'Location', render: (c) => <LocationCell c={c} /> },
        { key: 'specialty', header: 'Trade', render: (c) => <TradeCell c={c} /> },
        { key: 'id', header: 'ID', render: (c) => <IdCell c={c} /> },
        {
            key: 'applied',
            header: 'Applied',
            align: 'right',
            render: (c) => (
                <span className="whitespace-nowrap text-[hsl(var(--v2-fg-muted))]">{formatRelative(c.created_at)}</span>
            ),
        },
        { key: 'actions', header: 'Actions', align: 'right', render: (c) => <ActionsCell c={c} actions={actions} /> },
    ];
}
