import { Badge } from '@/admin/ui/badge';
import type { Column } from '@/admin/patterns/data-table';
import { formatDate, formatMoney, formatRelative } from '@/admin/lib/formatters';
import { STAGE_TONE, type DealEntry } from './pipeline';

export const dealColumns: Column<DealEntry>[] = [
    {
        key: 'title',
        header: 'Deal',
        sortable: true,
        render: (d) => <span className="font-medium text-[hsl(var(--v2-fg))]">{d.title}</span>,
    },
    {
        key: 'customer',
        header: 'Customer',
        render: (d) => (d.customer ? `${d.customer.first_name} ${d.customer.last_name}` : '—'),
    },
    {
        key: 'stage',
        header: 'Stage',
        sortable: true,
        render: (d) => <Badge tone={STAGE_TONE[d.stage] ?? 'neutral'}>{d.stage_label}</Badge>,
    },
    {
        key: 'value',
        header: 'Value',
        align: 'right',
        sortable: true,
        render: (d) => (d.value_cents ? formatMoney(d.value_cents) : '—'),
        csv: (d) => (d.value_cents ? (d.value_cents / 100).toFixed(2) : ''),
    },
    {
        key: 'expected_close',
        header: 'Expected Close',
        sortable: true,
        render: (d) => (d.expected_close_date ? formatDate(d.expected_close_date, 'PP') : '—'),
    },
    {
        key: 'company',
        header: 'Company',
        render: (d) => d.company?.name ?? '—',
    },
    {
        key: 'owner',
        header: 'Owner',
        render: (d) => d.owner?.name ?? '—',
    },
    {
        key: 'age',
        header: 'Created',
        align: 'right',
        sortable: true,
        render: (d) => (d.created_at ? formatRelative(d.created_at) : '—'),
    },
];
