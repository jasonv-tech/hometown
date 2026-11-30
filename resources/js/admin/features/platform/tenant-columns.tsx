import type { Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { count, dollars, revenueText, seconds, shortDate, STAGES, type Tenant } from './types';

const STATUS: Record<Tenant['status'], { label: string; tone: 'success' | 'warning' | 'destructive' }> = {
    active: { label: 'Active', tone: 'success' },
    pending: { label: 'Pending', tone: 'warning' },
    suspended: { label: 'Suspended', tone: 'destructive' },
};

const muted = 'text-xs text-[hsl(var(--v2-fg-muted))]';

/** The columns that only show data: who, how far along, what they paid and cost, credits and calls. */
const DATA_COLUMNS: Column<Tenant>[] = [
    {
        key: 'tenant',
        header: 'Account',
        csv: (t) => t.name,
        render: (t) => (
            <div>
                <div className="font-medium text-[hsl(var(--v2-fg))]">{t.name}</div>
                <div className={muted}>
                    {t.region} · {t.currency}
                    {t.owner === null ? '' : ` · ${t.owner}`} · opened {shortDate(t.opened_at)}
                </div>
            </div>
        ),
    },
    {
        key: 'stage',
        header: 'Stage',
        csv: (t) => `${STAGES[t.stage].label} / ${STATUS[t.status].label}`,
        render: (t) => (
            <div className="flex flex-wrap gap-1">
                <Badge tone={STAGES[t.stage].tone}>{STAGES[t.stage].label}</Badge>
                {t.status === 'active' ? null : <Badge tone={STATUS[t.status].tone}>{STATUS[t.status].label}</Badge>}
            </div>
        ),
    },
    {
        key: 'last',
        header: 'Last call',
        csv: (t) => t.last_call_at ?? '',
        render: (t) => <span className={muted}>{shortDate(t.last_call_at)}</span>,
    },
    {
        key: 'revenue',
        header: 'Revenue',
        align: 'right',
        className: 'tabular-nums',
        csv: (t) => revenueText(t.revenue),
        render: (t) => revenueText(t.revenue),
    },
    {
        key: 'cost',
        header: 'Model cost',
        align: 'right',
        className: 'tabular-nums',
        csv: (t) => dollars(t.cost_live_micro + t.cost_test_micro),
        render: (t) => (
            <div>
                <div>{dollars(t.cost_live_micro + t.cost_test_micro)}</div>
                <div className={muted}>{dollars(t.cost_test_micro)} test</div>
            </div>
        ),
    },
    {
        key: 'credits',
        header: 'Credits',
        align: 'right',
        className: 'tabular-nums',
        csv: (t) => `${String(t.balance)} left, ${String(t.credits_sold)} sold, ${String(t.credits_given)} given`,
        render: (t) => (
            <div>
                <div>{count(t.balance)} left</div>
                <div className={muted}>
                    {count(t.credits_sold)} sold · {count(t.credits_given)} given
                </div>
            </div>
        ),
    },
    {
        key: 'calls',
        header: 'Live calls',
        align: 'right',
        className: 'tabular-nums',
        csv: (t) => String(t.live_calls),
        render: (t) => (
            <div>
                <div>{count(t.live_calls)}</div>
                <div className={muted}>
                    {count(t.test_calls)} test · {seconds(t.p95_ms)}
                </div>
            </div>
        ),
    },
];

/** The tenants table: the data, then the two actions on each account. */
export function tenantColumns(actions: {
    grant: (t: Tenant) => void;
    setStatus: (t: Tenant, status: 'active' | 'suspended') => void;
}): Column<Tenant>[] {
    return [
        ...DATA_COLUMNS,
        {
            key: 'actions',
            header: '',
            render: (t) => (
                <div className="flex justify-end gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            actions.grant(t);
                        }}
                    >
                        Grant credits
                    </Button>
                    {t.status === 'active' ? (
                        <Button
                            size="sm"
                            variant="ghost"
                            className="text-[hsl(var(--v2-destructive-fg))]"
                            onClick={() => {
                                actions.setStatus(t, 'suspended');
                            }}
                        >
                            Suspend
                        </Button>
                    ) : (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                actions.setStatus(t, 'active');
                            }}
                        >
                            Activate
                        </Button>
                    )}
                </div>
            ),
        },
    ];
}
