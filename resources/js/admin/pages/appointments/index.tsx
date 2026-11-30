import type { ReactElement } from 'react';
import { Head, router } from '@inertiajs/react';
import { CalendarCheck, CalendarDays, CheckCircle, XCircle } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable } from '@/admin/patterns/data-table';
import { StatCard } from '@/admin/patterns/stat-card';
import { COLUMNS, PhoneCard } from '@/admin/features/appointments/columns';
import { DateFilters } from '@/admin/features/appointments/DateFilters';
import type { AppointmentsProps } from '@/admin/features/appointments/types';

function Counts({ counts }: { counts: AppointmentsProps['counts'] }): ReactElement {
    return (
        <div className="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard
                label="Today"
                value={counts.today}
                icon={CalendarCheck}
                tone="primary"
                hint="Not counting cancelled or declined"
            />
            <StatCard
                label="This week"
                value={counts.week}
                icon={CalendarDays}
                tone="info"
                hint="Not counting cancelled or declined"
            />
            <StatCard
                label="Completed"
                value={counts.completed}
                icon={CheckCircle}
                tone="success"
                hint="Matching the filters"
            />
            <StatCard
                label="Cancelled or declined"
                value={counts.cancelled}
                icon={XCircle}
                tone="destructive"
                hint="Matching the filters"
            />
        </div>
    );
}

export default function AppointmentsIndex({ appointments, filters, counts }: AppointmentsProps): ReactElement {
    return (
        <>
            <Head title="Appointments" />
            <Shell breadcrumbs={[{ label: 'Appointments' }]} title="Appointments">
                <Counts counts={counts} />
                <DateFilters filters={filters} />
                <DataTable
                    columns={COLUMNS}
                    rows={appointments.data}
                    meta={appointments.meta}
                    rowKey={(a) => a.id}
                    basePath="/dashboard/v2/appointments"
                    onRowClick={(a) => {
                        router.visit(`/dashboard/v2/appointments/${String(a.id)}`);
                    }}
                    phoneCard={(a) => <PhoneCard a={a} />}
                    emptyTitle="No appointments"
                />
            </Shell>
        </>
    );
}
