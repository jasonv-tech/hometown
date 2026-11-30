import { useState, type ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { CalendarClock } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { EmptyState } from '@/admin/patterns/empty-state';
import { StatCard } from '@/admin/patterns/stat-card';
import { formatDate, formatDateTZ } from '@/admin/lib/formatters';
import { appointmentStatus } from '@/admin/lib/appointment-status';
import { ContractorPicker } from '@/admin/patterns/contractor-picker';

interface Company {
    id: number;
    name: string;
    zipcode?: string | null;
}

interface Appointment {
    id: number;
    title: string;
    scheduled_at: string | null;
    duration_minutes: number;
    customer: string;
    status: string | number;
}

interface Props {
    companies: Company[];
    selected_company: Company | null;
    appointments: Appointment[];
    range: { start: string; end: string };
}

function Bookings({ company, appointments }: { company: Company; appointments: Appointment[] }): ReactElement {
    const totalMinutes = appointments.reduce((sum, a) => sum + a.duration_minutes, 0);
    const totalHours = (totalMinutes / 60).toFixed(1);
    return (
        <>
            <div className="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
                <StatCard label="Appointments" value={appointments.length} icon={CalendarClock} tone="info" />
                <StatCard
                    label="Total hours"
                    value={`${totalHours}h`}
                    tone="primary"
                    hint={`${String(totalMinutes)} minutes booked`}
                />
                <StatCard
                    label="Avg duration"
                    value={`${String(Math.round(totalMinutes / appointments.length))}m`}
                    tone="neutral"
                />
            </div>
            <Card>
                <CardHeader>
                    <CardTitle>{company.name}</CardTitle>
                    <CardDescription>
                        {appointments.length} upcoming appointment{appointments.length !== 1 ? 's' : ''}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <ul className="divide-y divide-[hsl(var(--v2-border))]">
                        {appointments.map((a) => {
                            const sc = appointmentStatus(a.status, a.scheduled_at);
                            return (
                                <li key={a.id} className="flex items-center gap-3 py-3 text-sm">
                                    <span className={`size-2 shrink-0 rounded-full ${sc.dot}`} title={sc.label} />
                                    <span className="w-48 text-[hsl(var(--v2-fg-muted))]">
                                        {a.scheduled_at ? formatDateTZ(a.scheduled_at) : '—'}
                                    </span>
                                    <span className="flex-1 font-medium text-[hsl(var(--v2-fg))]">{a.title}</span>
                                    <span className="text-[hsl(var(--v2-fg-muted))]">{a.customer}</span>
                                    <Badge tone={sc.tone}>{sc.label}</Badge>
                                    <Badge tone="neutral">{a.duration_minutes}m</Badge>
                                </li>
                            );
                        })}
                    </ul>
                </CardContent>
            </Card>
        </>
    );
}

export default function ContractorCalendar({ companies, selected_company, appointments, range }: Props): ReactElement {
    const [now] = useState(() => new Date());
    const endFormat = range.end.startsWith(String(now.getFullYear())) ? 'MMM d' : 'MMM d, yyyy';

    return (
        <>
            <Head title="Contractor calendar" />
            <Shell
                breadcrumbs={[{ label: 'Contractor calendar' }]}
                title="Contractor calendar"
                subtitle={`Booked appointments from ${formatDate(range.start, 'MMM d')} to ${formatDate(range.end, endFormat)}.`}
                actions={
                    <ContractorPicker
                        companies={companies}
                        selected={selected_company?.id ?? null}
                        path="/dashboard/v2/contractor-calendar"
                    />
                }
            >
                {!selected_company ? (
                    <EmptyState
                        icon={CalendarClock}
                        title="Pick a contractor to see bookings"
                        description="We'll show their next 30 days so you can spot gaps and conflicts."
                    />
                ) : appointments.length === 0 ? (
                    <EmptyState
                        icon={CalendarClock}
                        title="No appointments booked"
                        description={`${selected_company.name} has no scheduled work in this range.`}
                    />
                ) : (
                    <Bookings company={selected_company} appointments={appointments} />
                )}
            </Shell>
        </>
    );
}
