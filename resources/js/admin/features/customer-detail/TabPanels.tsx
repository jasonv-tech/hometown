import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { ArrowRight, Calendar, FileText } from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { EmptyState } from '@/admin/patterns/empty-state';
import { AppointmentList, AppointmentRow, JobAmount } from '@/admin/patterns/appointment-list';
import { formatRelative, formatMoney, formatDateTZ } from '@/admin/lib/formatters';
import { appointmentStatus, showsAmount } from '@/admin/lib/appointment-status';
import { STAGE_TONE, type AppointmentEntry, type DealEntry } from './types';

/** The jobs first: deals are the pros' sales pipeline, and most customers have none. */
export function OverviewTab({
    appointments,
    deals,
}: {
    appointments: AppointmentEntry[];
    deals: DealEntry[];
}): ReactElement {
    return (
        <div className="space-y-4">
            <Card>
                <CardHeader>
                    <CardTitle>Recent appointments</CardTitle>
                </CardHeader>
                <CardContent>
                    {appointments.length === 0 ? (
                        <EmptyState icon={Calendar} title="No appointments" description="Bookings will appear here." />
                    ) : (
                        <AppointmentList>
                            {appointments.slice(0, 5).map((a) => {
                                const s = appointmentStatus(a.status, a.scheduled_at);
                                return (
                                    <AppointmentRow
                                        key={a.id}
                                        id={a.id}
                                        service={a.service}
                                        when={a.scheduled_at ? formatDateTZ(a.scheduled_at) : 'Not scheduled yet'}
                                        end={<Badge tone={s.tone}>{s.label}</Badge>}
                                        amount={showsAmount(a) ? <JobAmount job={a} /> : null}
                                    />
                                );
                            })}
                        </AppointmentList>
                    )}
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Recent deals</CardTitle>
                    <CardDescription>
                        {deals.length} deal{deals.length !== 1 ? 's' : ''} across all companies
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {deals.length === 0 ? (
                        <EmptyState
                            icon={FileText}
                            title="No deals"
                            description="Deals will appear here when created."
                        />
                    ) : (
                        <ul className="divide-y divide-[hsl(var(--v2-border))] text-sm">
                            {deals.slice(0, 10).map((deal) => (
                                <li key={deal.id} className="flex items-center gap-3 py-2.5">
                                    <span className="min-w-0 flex-1 truncate font-medium text-[hsl(var(--v2-fg))]">
                                        {deal.title}
                                    </span>
                                    <Badge tone={STAGE_TONE[deal.stage] ?? 'neutral'}>{deal.stage_label}</Badge>
                                    {deal.value_cents ? (
                                        <span className="text-xs font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                                            {formatMoney(deal.value_cents)}
                                        </span>
                                    ) : null}
                                    {deal.updated_at ? (
                                        <span className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                            {formatRelative(deal.updated_at)}
                                        </span>
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}

function AppointmentTableRow({ a }: { a: AppointmentEntry }): ReactElement {
    const s = appointmentStatus(a.status, a.scheduled_at);
    return (
        <tr className="transition-colors hover:bg-[hsl(var(--v2-surface-1))]">
            <td className="px-3 py-2">
                <Link
                    href={`/dashboard/v2/appointments/${String(a.id)}`}
                    className="font-mono text-xs text-[hsl(var(--v2-fg))] hover:underline"
                >
                    #{a.id}
                </Link>
            </td>
            <td className="px-3 py-2 text-[hsl(var(--v2-fg-muted))]">
                {a.scheduled_at ? formatDateTZ(a.scheduled_at) : '—'}
            </td>
            <td className="px-3 py-2 font-medium">{a.service}</td>
            <td className="px-3 py-2 text-[hsl(var(--v2-fg-muted))]">{a.contractor}</td>
            <td className="px-3 py-2">
                <Badge tone={s.tone}>{s.label}</Badge>
            </td>
            <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                <JobAmount job={a} />
            </td>
        </tr>
    );
}

export function AppointmentsTab({
    appointments,
    firstName,
}: {
    appointments: AppointmentEntry[];
    firstName: string;
}): ReactElement {
    return (
        <Card>
            <CardHeader>
                <div className="flex items-center justify-between">
                    <CardTitle>All appointments ({appointments.length})</CardTitle>
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/dashboard/v2/appointments?q=${encodeURIComponent(firstName)}`}>
                            View all <ArrowRight className="size-3" />
                        </Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                {appointments.length === 0 ? (
                    <EmptyState icon={Calendar} title="No appointments" description="This customer has no bookings." />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="bg-[hsl(var(--v2-surface-1))] text-left text-[11px] font-medium tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                                <tr>
                                    <th className="px-3 py-2">ID</th>
                                    <th className="px-3 py-2">Scheduled</th>
                                    <th className="px-3 py-2">Service</th>
                                    <th className="px-3 py-2">Contractor</th>
                                    <th className="px-3 py-2">Status</th>
                                    <th className="px-3 py-2 text-right">Price</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[hsl(var(--v2-border))]">
                                {appointments.map((a) => (
                                    <AppointmentTableRow key={a.id} a={a} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function DealRow({ deal }: { deal: DealEntry }): ReactElement {
    return (
        <tr className="transition-colors hover:bg-[hsl(var(--v2-surface-1))]">
            <td className="px-3 py-2 font-medium">{deal.title}</td>
            <td className="px-3 py-2">
                <Badge tone={STAGE_TONE[deal.stage] ?? 'neutral'}>{deal.stage_label}</Badge>
            </td>
            <td className="px-3 py-2 text-[hsl(var(--v2-fg-muted))]">{deal.owner?.name ?? '—'}</td>
            <td className="px-3 py-2 text-right tabular-nums">
                {deal.value_cents ? formatMoney(deal.value_cents) : '—'}
            </td>
            <td className="px-3 py-2 text-right text-[hsl(var(--v2-fg-muted))]">
                {deal.updated_at ? formatRelative(deal.updated_at) : '—'}
            </td>
        </tr>
    );
}

export function DealsTab({ deals }: { deals: DealEntry[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>All deals ({deals.length})</CardTitle>
            </CardHeader>
            <CardContent>
                {deals.length === 0 ? (
                    <EmptyState
                        icon={FileText}
                        title="No deals"
                        description="Deals linked to this customer appear here."
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="bg-[hsl(var(--v2-surface-1))] text-left text-[11px] font-medium tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                                <tr>
                                    <th className="px-3 py-2">Title</th>
                                    <th className="px-3 py-2">Stage</th>
                                    <th className="px-3 py-2">Owner</th>
                                    <th className="px-3 py-2 text-right">Value</th>
                                    <th className="px-3 py-2 text-right">Updated</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[hsl(var(--v2-border))]">
                                {deals.map((deal) => (
                                    <DealRow key={deal.id} deal={deal} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
