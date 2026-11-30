import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { JobAmount } from '@/admin/patterns/appointment-list';
import { TextsOffBadge } from '@/admin/patterns/texts-off-badge';
import type { Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { formatDateTZ } from '@/admin/lib/formatters';
import { appointmentStatus, appointmentSource } from '@/admin/lib/appointment-status';
import type { Appointment } from './types';

const companyName = (company: NonNullable<Appointment['company']>): string => company.name?.trim() || 'Unnamed company';

function ContractorCell({ company }: { company: Appointment['company'] }): ReactElement {
    if (!company) return <span className="text-[hsl(var(--v2-fg-subtle))]">—</span>;
    return (
        <span className="flex items-center gap-2">
            <span className="whitespace-nowrap">{companyName(company)}</span>
            {company.is_admin ? <Badge tone="info">Hometown</Badge> : null}
        </span>
    );
}

function StatusCell({ a }: { a: Appointment }): ReactElement {
    const s = appointmentStatus(a.status, a.scheduled_at);
    return <Badge tone={s.tone}>{s.label}</Badge>;
}

export const COLUMNS: Column<Appointment>[] = [
    {
        key: 'id',
        header: '#',
        render: (a) => (
            <span className="flex items-center gap-2">
                <Link
                    href={`/dashboard/v2/appointments/${String(a.id)}`}
                    className="font-mono text-xs text-[hsl(var(--v2-fg))] hover:underline"
                >
                    #{a.id}
                </Link>
                {a.is_test ? <Badge tone="destructive">TEST</Badge> : null}
            </span>
        ),
    },
    {
        key: 'scheduled',
        header: 'Scheduled',
        render: (a) => <span className="whitespace-nowrap">{a.scheduled_at ? formatDateTZ(a.scheduled_at) : '—'}</span>,
    },
    // A number, or a name: a number never breaks at its dash.
    {
        key: 'customer',
        header: 'Customer',
        render: (a) => (
            <span className="flex flex-col items-start gap-1">
                {a.customer_name ? (
                    <span className={/^[(+\d]/.test(a.customer_name) ? 'whitespace-nowrap tabular-nums' : undefined}>
                        {a.customer_name}
                    </span>
                ) : (
                    // As the pro's Jobs and the dashboard say it.
                    <span className="whitespace-nowrap text-[hsl(var(--v2-fg-muted))]">No customer on file</span>
                )}
                {/* As the pro's pages say it: they texted STOP, so the team calls. */}
                {a.texts_off ? <TextsOffBadge /> : null}
            </span>
        ),
    },
    {
        key: 'service',
        header: 'Service',
        // For AI bookings prefer the row's own service_title (the AI-confirmed service name) over listing.title,
        // the listing is often the catch-all admin row whose title doesn't match what the customer agreed to. What
        // was booked, as the job's page and the pro name it; the listing only when the job has no title.
        render: (a) => a.service_title || a.listing?.title || '—',
    },
    {
        key: 'contractor',
        header: 'Contractor',
        render: (a) => <ContractorCell company={a.company} />,
    },
    {
        key: 'status',
        header: 'Status',
        render: (a) => <StatusCell a={a} />,
    },
    {
        key: 'source',
        header: 'Source',
        // Neutral, whatever it is: in the status's cyan beside it, "Homie" read as a second status.
        render: (a) => <Badge tone="neutral">{appointmentSource(a.source, a.created_by_ai)}</Badge>,
    },
    // Money never breaks across lines.
    {
        key: 'price',
        header: 'Price',
        align: 'right',
        render: (a) => <JobAmount job={a} />,
    },
];

/** The row on a phone, where the table's columns would not fit. */
export function PhoneCard({ a }: { a: Appointment }): ReactElement {
    const s = appointmentStatus(a.status, a.scheduled_at);
    const contractor = a.company ? companyName(a.company) : null;
    return (
        <div className="space-y-1 text-sm">
            <div className="flex items-start justify-between gap-3">
                <Link
                    href={`/dashboard/v2/appointments/${String(a.id)}`}
                    className="min-w-0 font-medium text-[hsl(var(--v2-fg))]"
                >
                    {a.service_title || a.listing?.title || 'Appointment'}
                </Link>
                <Badge tone={s.tone}>{s.label}</Badge>
            </div>
            <p className="text-[hsl(var(--v2-fg-muted))]">
                {a.scheduled_at ? formatDateTZ(a.scheduled_at) : 'Not scheduled yet'} ·{' '}
                {a.customer_name ?? 'No customer on file'}
            </p>
            {a.texts_off ? <TextsOffBadge /> : null}
            {contractor ? <p className="truncate text-[hsl(var(--v2-fg-muted))]">{contractor}</p> : null}
            <div className="flex items-center justify-between gap-3 pt-1">
                <span className="flex items-center gap-2 text-xs text-[hsl(var(--v2-fg-muted))]">
                    <span className="font-mono">#{a.id}</span>
                    <span aria-hidden>·</span>
                    {appointmentSource(a.source, a.created_by_ai)}
                    {a.is_test ? <Badge tone="destructive">TEST</Badge> : null}
                </span>
                <span className="font-medium">
                    <JobAmount job={a} />
                </span>
            </div>
        </div>
    );
}
