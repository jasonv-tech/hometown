import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { CalendarDays, Clock, ListChecks, MoreHorizontal, PauseCircle, PhoneCall, PlayCircle } from 'lucide-react';
import type { Column } from '@/admin/patterns/data-table';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/admin/ui/dropdown-menu';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { serviceArea } from '@/admin/lib/service-area';
import type { Company, Contractor, Reputation } from './types';

const tierTone: Record<string, 'success' | 'neutral' | 'warning' | 'destructive'> = {
    initiate: 'neutral',
    apprentice: 'neutral',
    journeyman: 'neutral',
    expert: 'success',
    master: 'success',
    champion: 'warning',
    legendary: 'warning',
    mythic: 'destructive',
    ascended: 'destructive',
    sovereign: 'destructive',
};

const NONE = <span className="text-[hsl(var(--v2-fg-muted))]">—</span>;

function CompanyCell({ companies }: { companies: Company[] }): ReactElement {
    const co = companies[0];
    if (!co) return NONE;
    return (
        <span className="flex min-w-0 items-center gap-2">
            <span className="max-w-[200px] truncate" title={co.name}>
                {co.name}
            </span>
            {co.is_admin ? <Badge tone="info">Hometown</Badge> : null}
            {companies.length > 1 ? <Badge tone="neutral">+{companies.length - 1}</Badge> : null}
        </span>
    );
}

function LocationCell({ company }: { company: Company | undefined }): ReactElement {
    const { area, radius } = company ? serviceArea(company) : { area: null, radius: null };
    if (!area) return NONE;
    return (
        <div className="min-w-0">
            <div className="text-sm">{area}</div>
            {radius ? <div className="text-xs text-[hsl(var(--v2-fg-muted))]">{radius}</div> : null}
        </div>
    );
}

function TierBadge({ rep }: { rep: Reputation | undefined }): ReactElement {
    if (!rep) return NONE;
    return (
        <Badge
            tone={tierTone[rep.tier] ?? 'neutral'}
            title={`${rep.xp.toLocaleString()} points from jobs, reviews and referrals`}
        >
            {rep.tier.charAt(0).toUpperCase() + rep.tier.slice(1)}
        </Badge>
    );
}

function NetworkCell({ rep }: { rep: Reputation | undefined }): ReactElement {
    if (!rep) return NONE;
    return (
        <div className="text-right whitespace-nowrap">
            <div>
                {rep.connections} {rep.connections === 1 ? 'connection' : 'connections'}
            </div>
            <div className="text-xs text-[hsl(var(--v2-fg-muted))]">
                {rep.referrals_given} sent · {rep.referrals_received} received
            </div>
        </div>
    );
}

function RowActions({ c, onToggle }: { c: Contractor; onToggle: (c: Contractor) => void }): ReactElement {
    const companyId = c.companies[0]?.id;
    const nameQuery = encodeURIComponent(c.first_name);
    return (
        <div className="flex items-center justify-end gap-1">
            <Button size="sm" variant="ghost" asChild>
                <Link href={`/dashboard/v2/contractors/${String(c.id)}`}>Open</Link>
            </Button>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button size="icon-sm" variant="ghost" aria-label={`More for ${c.first_name}`}>
                        <MoreHorizontal className="size-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent>
                    <DropdownMenuItem asChild>
                        <Link href={`/dashboard/v2/calls/new?company_id=${String(companyId ?? '')}`}>
                            <PhoneCall /> Book a job
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link href={`/dashboard/v2/contractor-calendar?company_id=${String(companyId ?? '')}`}>
                            <CalendarDays /> Calendar
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link href={`/dashboard/v2/contractor-availability?company_id=${String(companyId ?? '')}`}>
                            <Clock /> Availability
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link href={`/dashboard/v2/appointments?q=${nameQuery}`}>
                            <ListChecks /> Appointments
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    {c.is_active ? (
                        <DropdownMenuItem
                            tone="destructive"
                            onSelect={() => {
                                onToggle(c);
                            }}
                        >
                            <PauseCircle /> Suspend
                        </DropdownMenuItem>
                    ) : (
                        <DropdownMenuItem
                            onSelect={() => {
                                onToggle(c);
                            }}
                        >
                            <PlayCircle /> Turn back on
                        </DropdownMenuItem>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}

export function columnsFor(onToggle: (c: Contractor) => void): Column<Contractor>[] {
    return [
        {
            key: 'name',
            header: 'Contractor',
            sortable: true,
            // The name on one line and the email under it: one column where two made every row tall.
            render: (c) => (
                <div className="min-w-0">
                    <Link
                        href={`/dashboard/v2/contractors/${String(c.id)}`}
                        className="font-medium whitespace-nowrap text-[hsl(var(--v2-fg))] hover:underline"
                    >
                        {c.first_name} {c.last_name}
                    </Link>
                    <div className="max-w-[220px] truncate text-xs text-[hsl(var(--v2-fg-muted))]" title={c.email}>
                        {c.email}
                    </div>
                </div>
            ),
            csv: (c) => `${c.first_name} ${c.last_name} <${c.email}>`,
        },
        {
            key: 'company',
            header: 'Company',
            render: (c) => <CompanyCell companies={c.companies} />,
            csv: (c) => c.companies.map((co) => co.name).join(' | '),
        },
        {
            key: 'location',
            header: 'Location',
            render: (c) => <LocationCell company={c.companies[0]} />,
            csv: (c) => (c.companies[0] ? (serviceArea(c.companies[0]).area ?? '') : ''),
        },
        {
            key: 'tier',
            header: 'Tier',
            render: (c) => <TierBadge rep={c.reputation} />,
            csv: (c) => c.reputation?.tier ?? '—',
        },
        {
            key: 'jobs',
            header: 'Jobs',
            align: 'right',
            render: (c) => c.reputation?.jobs ?? 0,
            csv: (c) => String(c.reputation?.jobs ?? 0),
        },
        {
            // Referrals and connections are both the pro's network: one column, two short lines.
            key: 'network',
            header: 'Network',
            align: 'right',
            render: (c) => <NetworkCell rep={c.reputation} />,
            csv: (c) =>
                c.reputation
                    ? `${String(c.reputation.connections)} connections; referrals ${String(c.reputation.referrals_given)} sent, ${String(c.reputation.referrals_received)} received`
                    : '—',
        },
        {
            key: 'status',
            header: 'Status',
            render: (c) => (
                <Badge tone={c.is_active ? 'success' : 'destructive'}>{c.is_active ? 'Active' : 'Suspended'}</Badge>
            ),
            csv: (c) => (c.is_active ? 'Active' : 'Suspended'),
        },
        {
            key: 'actions',
            header: '',
            align: 'right',
            render: (c) => <RowActions c={c} onToggle={onToggle} />,
        },
    ];
}
