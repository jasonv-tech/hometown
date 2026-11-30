import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { formatRelative } from '@/admin/lib/formatters';

interface Notification {
    id: number;
    subject: string;
    type: string;
    recipient_type: string;
    status: string;
    sent_count: number;
    failed_count: number;
    created_at: string;
}

interface Props {
    notifications: {
        data: Notification[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
}

const STATUS_TONE: Record<string, 'success' | 'warning' | 'destructive' | 'primary' | 'neutral'> = {
    queued: 'warning',
    sending: 'primary',
    sent: 'success',
    failed: 'destructive',
};

export default function NotificationsIndex({ notifications }: Props): ReactElement {
    const columns: Column<Notification>[] = [
        {
            key: 'subject',
            header: 'Subject',
            render: (n) => <span className="font-medium text-[hsl(var(--v2-fg))]">{n.subject}</span>,
            csv: (n) => n.subject,
        },
        {
            key: 'type',
            header: 'Channel',
            render: (n) => <Badge tone="info">{n.type}</Badge>,
            csv: (n) => n.type,
        },
        {
            key: 'recipients',
            header: 'Recipients',
            render: (n) => n.recipient_type,
            csv: (n) => n.recipient_type,
        },
        {
            key: 'status',
            header: 'Status',
            render: (n) => <Badge tone={STATUS_TONE[n.status] ?? 'neutral'}>{n.status}</Badge>,
            csv: (n) => n.status,
        },
        {
            key: 'delivery',
            header: 'Sent / Failed',
            align: 'right',
            render: (n) => (
                <span className="tabular-nums">
                    <span className="text-[hsl(var(--v2-success-fg))]">{n.sent_count}</span>
                    {' / '}
                    <span className="text-[hsl(var(--v2-destructive-fg))]">{n.failed_count}</span>
                </span>
            ),
            csv: (n) => `${String(n.sent_count)}/${String(n.failed_count)}`,
        },
        {
            key: 'when',
            header: 'Created',
            align: 'right',
            render: (n) => formatRelative(n.created_at),
            csv: (n) => n.created_at,
        },
    ];

    return (
        <>
            <Head title="Notifications" />
            <Shell breadcrumbs={[{ label: 'Notifications' }]} title="Notifications">
                <DataTable
                    columns={columns}
                    rows={notifications.data}
                    meta={notifications.meta}
                    rowKey={(n) => n.id}
                    basePath="/dashboard/v2/notifications"
                    searchable={false}
                    emptyIcon={Bell}
                    emptyTitle="No messages sent to users"
                    emptyDescription="Sending one message to every account is turned off until unsubscribes and the texting rules are set up."
                    csvFilename="notifications.csv"
                />
            </Shell>
        </>
    );
}
