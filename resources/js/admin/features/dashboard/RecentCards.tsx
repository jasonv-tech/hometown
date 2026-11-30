import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { appointmentStatus } from '@/admin/lib/appointment-status';
import { formatRelative } from '@/admin/lib/formatters';
import { EmptyState } from '@/admin/patterns/empty-state';
import { Badge } from '@/admin/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { PRIORITY_TONE, type RecentAppointment, type RecentTicket } from './dashboardData';

function AppointmentRow({ a }: { a: RecentAppointment }): ReactElement {
    const status = appointmentStatus(a.status);
    return (
        <li className="-mx-2 flex items-center gap-3 rounded-[var(--v2-radius-sm)] px-2 py-3 text-sm transition-colors hover:bg-[hsl(var(--v2-surface-2))]">
            <Link href={`/dashboard/v2/appointments/${String(a.id)}`} className="min-w-0 flex-1 hover:underline">
                <span className="truncate font-medium text-[hsl(var(--v2-fg))]">{a.customer.trim() || 'Customer'}</span>
                <span className="text-[hsl(var(--v2-fg-muted))]"> · {a.service ?? 'Service'}</span>
            </Link>
            <Badge tone={status.tone}>{status.label}</Badge>
            <span className="hidden w-32 text-right text-xs text-[hsl(var(--v2-fg-subtle))] sm:inline">
                {a.updated_at ? formatRelative(a.updated_at) : '—'}
            </span>
        </li>
    );
}

export function RecentAppointmentsCard({ appointments }: { appointments: RecentAppointment[] }): ReactElement {
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <CardTitle>Recent appointments</CardTitle>
                <CardDescription>The bookings that changed most recently.</CardDescription>
            </CardHeader>
            <CardContent>
                {appointments.length === 0 ? (
                    <EmptyState title="No appointments yet" description="New bookings show up here as they change." />
                ) : (
                    <ul className="divide-y divide-[hsl(var(--v2-border))]">
                        {appointments.map((a) => (
                            <AppointmentRow key={a.id} a={a} />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function TicketRow({ t }: { t: RecentTicket }): ReactElement {
    return (
        <li>
            <Link
                href={`/dashboard/v2/support/${String(t.id)}`}
                className="block rounded-[var(--v2-radius-sm)] border border-[hsl(var(--v2-border))] p-3 transition-colors hover:bg-[hsl(var(--v2-surface-2))]"
            >
                <div className="flex items-start justify-between gap-2">
                    <p className="line-clamp-1 text-sm font-medium text-[hsl(var(--v2-fg))]">{t.subject}</p>
                    <Badge tone={PRIORITY_TONE[t.priority] ?? 'neutral'}>
                        {t.priority.charAt(0).toUpperCase() + t.priority.slice(1)}
                    </Badge>
                </div>
                <p className="mt-1 truncate text-xs text-[hsl(var(--v2-fg-muted))]">{t.user}</p>
                <p className="mt-1 text-[11px] text-[hsl(var(--v2-fg-subtle))]">
                    {t.created_at ? formatRelative(t.created_at) : ''}
                </p>
            </Link>
        </li>
    );
}

export function RecentTicketsCard({ tickets }: { tickets: RecentTicket[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Recent tickets</CardTitle>
                <CardDescription>The newest requests for help.</CardDescription>
            </CardHeader>
            <CardContent>
                {tickets.length === 0 ? (
                    <EmptyState
                        title="No support tickets"
                        description="When someone asks for help, it shows up here."
                    />
                ) : (
                    <ul className="space-y-3">
                        {tickets.map((t) => (
                            <TicketRow key={t.id} t={t} />
                        ))}
                    </ul>
                )}
                <Link
                    href="/dashboard/v2/support"
                    className="mt-3 flex items-center justify-center gap-1 border-t border-[hsl(var(--v2-border))] pt-3 text-xs font-medium text-[hsl(var(--v2-fg-muted))] hover:text-[hsl(var(--v2-fg))]"
                >
                    All tickets
                </Link>
            </CardContent>
        </Card>
    );
}
