import type { ReactElement, ReactNode } from 'react';
import { IconAlertTriangle, IconCircleCheck, IconUsers } from '@tabler/icons-react';
import { appointmentStatus } from '@/admin/lib/appointment-status';
import { useChartColors } from '@/admin/lib/useChartColors';
import { EmptyState } from '@/admin/patterns/empty-state';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { Chart } from '@/lib/Chart';
import { money, type Stats } from './dashboardData';

/** The words and tones of the status badges; "on the way" takes a lighter primary to stay apart from "in progress". */
function slicesOf(breakdown: Stats['status_breakdown'], colors: ReturnType<typeof useChartColors>) {
    const count = (status: string): number => breakdown[status] ?? 0;
    return [
        { value: count('pending'), name: appointmentStatus('pending').label, color: colors.warning },
        { value: count('scheduled'), name: appointmentStatus('scheduled').label, color: colors.info },
        { value: count('on_route'), name: appointmentStatus('on_route').label, color: colors.primarySoft },
        { value: count('in_progress'), name: appointmentStatus('in_progress').label, color: colors.primary },
        { value: count('completed'), name: appointmentStatus('completed').label, color: colors.success },
        { value: count('cancelled'), name: 'Cancelled or declined', color: colors.destructive },
    ];
}

/** The ring of the last 30 days' bookings, its legend the list beside it with each count. */
export function StatusCard({ breakdown }: { breakdown: Stats['status_breakdown'] }): ReactElement {
    const colors = useChartColors();
    const slices = slicesOf(breakdown, colors);
    const total = Object.values(breakdown).reduce<number>((a, b) => a + (b ?? 0), 0);
    const option = {
        tooltip: {
            trigger: 'item',
            backgroundColor: colors.surface,
            borderColor: colors.border,
            textStyle: { color: colors.fg },
        },
        legend: { show: false },
        series: [
            {
                type: 'pie',
                radius: ['58%', '88%'],
                center: ['50%', '50%'],
                avoidLabelOverlap: true,
                itemStyle: { borderRadius: 4, borderColor: 'transparent', borderWidth: 2 },
                label: { show: false },
                data: slices.map((s) => ({ value: s.value, name: s.name, itemStyle: { color: s.color } })),
            },
        ],
    };
    return (
        <Card>
            <CardHeader>
                <CardTitle>Bookings by status</CardTitle>
                <CardDescription>
                    {total === 1
                        ? 'Where the 1 booking of the last 30 days stands'
                        : `Where the ${String(total)} bookings of the last 30 days stand`}
                </CardDescription>
            </CardHeader>
            <CardContent>
                {total === 0 ? (
                    <EmptyState title="No bookings in the last 30 days" />
                ) : (
                    <div className="flex items-center gap-4">
                        <div className="w-32 shrink-0 sm:w-36">
                            <Chart option={option} style={{ height: 144 }} notMerge lazyUpdate />
                        </div>
                        <ul className="min-w-0 flex-1 space-y-1.5 text-sm">
                            {slices.map((s) => (
                                <li key={s.name} className="flex items-center gap-2">
                                    <span
                                        aria-hidden
                                        className="size-2.5 shrink-0 rounded-full"
                                        style={{ backgroundColor: s.color }}
                                    />
                                    {/* Whole, on two lines if it must: "Cancelled or declin…" said nothing. */}
                                    <span className="min-w-0 flex-1 leading-tight text-[hsl(var(--v2-fg-muted))]">
                                        {s.name}
                                    </span>
                                    <span className="shrink-0 font-medium text-[hsl(var(--v2-fg))] tabular-nums">
                                        {s.value}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function ServiceRow({ s }: { s: Stats['top_services'][number] }): ReactElement {
    return (
        <li className="flex items-center justify-between gap-3">
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium text-[hsl(var(--v2-fg))]">{s.name}</p>
                <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                    {s.count} {s.count === 1 ? 'job' : 'jobs'}
                    {s.unpriced > 0 && s.revenue_cents > 0 && `, ${String(s.unpriced)} with no price yet`}
                </p>
            </div>
            {s.revenue_cents > 0 ? (
                <span className="shrink-0 text-sm font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                    {money(s.revenue_cents)}
                </span>
            ) : (
                <span className="shrink-0 text-sm text-[hsl(var(--v2-fg-muted))]">No price yet</span>
            )}
        </li>
    );
}

export function TopServicesCard({ services }: { services: Stats['top_services'] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Top services</CardTitle>
                <CardDescription>The jobs finished most this month</CardDescription>
            </CardHeader>
            <CardContent>
                {services.length === 0 ? (
                    <EmptyState title="No jobs finished this month yet" />
                ) : (
                    <ul className="space-y-3">
                        {services.map((s) => (
                            <ServiceRow key={s.name} s={s} />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function ContractorStatusBar({
    label,
    count,
    total,
    color,
    icon,
}: {
    label: string;
    count: number;
    total: number;
    color: string;
    icon: ReactNode;
}): ReactElement {
    const pct = total > 0 ? Math.round((count / total) * 100) : 0;
    return (
        <div>
            <div className="mb-1 flex items-center justify-between text-xs">
                <span className="flex items-center gap-1.5 text-[hsl(var(--v2-fg-muted))]">
                    {icon}
                    {label}
                </span>
                <span className="font-semibold text-[hsl(var(--v2-fg))]">{count}</span>
            </div>
            <div className="h-1.5 w-full overflow-hidden rounded-full bg-[hsl(var(--v2-surface-2))]">
                <div className={`h-full ${color} transition-all`} style={{ width: `${String(pct)}%` }} />
            </div>
        </div>
    );
}

export function ProsCard({ stats }: { stats: Stats }): ReactElement {
    const { approved, pending, banned } = stats.contractors_by_status;
    const total = approved + pending + banned;
    return (
        <Card>
            <CardHeader>
                <CardTitle>Pros</CardTitle>
                <CardDescription>
                    {stats.total_pros.toLocaleString('en-US')} pro {stats.total_pros === 1 ? 'account' : 'accounts'} ·{' '}
                    {stats.total_listings.toLocaleString('en-US')} {stats.total_listings === 1 ? 'service' : 'services'}{' '}
                    listed
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div className="space-y-3">
                    <ContractorStatusBar
                        label="Approved"
                        count={approved}
                        total={total}
                        color="bg-emerald-500"
                        icon={<IconCircleCheck className="size-3.5 text-emerald-600" />}
                    />
                    <ContractorStatusBar
                        label="Waiting for approval"
                        count={pending}
                        total={total}
                        color="bg-amber-500"
                        icon={<IconAlertTriangle className="size-3.5 text-amber-600" />}
                    />
                    <ContractorStatusBar
                        label="Rejected"
                        count={banned}
                        total={total}
                        color="bg-rose-500"
                        icon={<IconUsers className="size-3.5 text-rose-600" />}
                    />
                </div>
            </CardContent>
        </Card>
    );
}
