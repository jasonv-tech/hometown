import type { ReactElement } from 'react';
import { Head, Link } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { formatRelative } from '@/admin/lib/formatters';
import { appointmentStatus } from '@/admin/lib/appointment-status';

interface Activity {
    id: number;
    status: string | number;
    status_label: string;
    note: string | null;
    actor: string;
    appointment: {
        id: number;
        user: { id: number; first_name: string; last_name: string } | null;
    } | null;
    created_at: string | null;
}

interface Props {
    activities: {
        data: Activity[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
}

export default function ActivitiesIndex({ activities }: Props): ReactElement {
    const columns: Column<Activity>[] = [
        {
            key: 'time',
            header: 'When',
            render: (a) => (a.created_at ? formatRelative(a.created_at) : '—'),
            csv: (a) => a.created_at ?? '',
        },
        {
            key: 'status',
            header: 'Moved to',
            // The same colors as the appointments list.
            render: (a) => <Badge tone={appointmentStatus(a.status).tone}>{a.status_label}</Badge>,
            csv: (a) => a.status_label,
        },
        {
            key: 'appointment',
            header: 'Appointment',
            render: (a) =>
                a.appointment ? (
                    <Link
                        href={`/dashboard/v2/appointments/${String(a.appointment.id)}`}
                        className="font-mono text-xs text-[hsl(var(--v2-fg))] hover:underline"
                    >
                        #{a.appointment.id}
                    </Link>
                ) : (
                    '—'
                ),
            csv: (a) => (a.appointment ? `#${String(a.appointment.id)}` : ''),
        },
        {
            key: 'customer',
            header: 'Customer',
            render: (a) =>
                a.appointment?.user ? (
                    <Link href={`/dashboard/v2/users/${String(a.appointment.user.id)}`} className="hover:underline">
                        {a.appointment.user.first_name} {a.appointment.user.last_name}
                    </Link>
                ) : (
                    '—'
                ),
            csv: (a) => (a.appointment?.user ? `${a.appointment.user.first_name} ${a.appointment.user.last_name}` : ''),
        },
        { key: 'actor', header: 'By', render: (a) => a.actor, csv: (a) => a.actor },
        { key: 'note', header: 'Note', render: (a) => a.note ?? '—', csv: (a) => a.note ?? '' },
    ];

    return (
        <>
            <Head title="Activities" />
            <Shell breadcrumbs={[{ label: 'Activities' }]} title="Activities">
                <DataTable
                    columns={columns}
                    rows={activities.data}
                    meta={activities.meta}
                    rowKey={(a) => a.id}
                    basePath="/dashboard/v2/activities"
                    phoneTitleKey="appointment"
                    searchPlaceholder="Search by appointment number, customer or note"
                    emptyTitle="No appointment has changed yet"
                    csvFilename="activity-log.csv"
                />
            </Shell>
        </>
    );
}
