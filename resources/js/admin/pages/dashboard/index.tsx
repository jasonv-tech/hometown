import type { ReactElement } from 'react';
import { Head, Link } from '@inertiajs/react';
import { BarChart3, Plus } from 'lucide-react';
import { IconCalendarEvent, IconHeadset, IconUserCheck } from '@tabler/icons-react';
import { ProsCard, StatusCard, TopServicesCard } from '@/admin/features/dashboard/BreakdownCards';
import { CallIntakeChart } from '@/admin/features/dashboard/CallIntakeChart';
import type { RecentAppointment, RecentTicket, Stats } from '@/admin/features/dashboard/dashboardData';
import { RecentAppointmentsCard, RecentTicketsCard } from '@/admin/features/dashboard/RecentCards';
import { RevenueCard } from '@/admin/features/dashboard/RevenueCard';
import { GrowthRow, MonthRow, TodayRow } from '@/admin/features/dashboard/StatRows';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';

interface Props {
    stats: Stats;
    recent_appointments: RecentAppointment[];
    recent_tickets?: RecentTicket[];
}

function HeaderActions(): ReactElement {
    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button variant="outline" asChild className="hidden md:inline-flex">
                <Link href="/dashboard/v2/appointments">
                    <IconCalendarEvent className="size-3.5" /> Appointments
                </Link>
            </Button>
            <Button variant="outline" asChild className="hidden md:inline-flex">
                <Link href="/dashboard/v2/pipeline">
                    <BarChart3 className="size-3.5" /> Pipeline
                </Link>
            </Button>
            <Button variant="outline" asChild className="hidden lg:inline-flex">
                <Link href="/dashboard/v2/pending-contractors">
                    <IconUserCheck className="size-3.5" /> Pending
                </Link>
            </Button>
            <Button variant="outline" asChild className="hidden lg:inline-flex">
                <Link href="/dashboard/v2/support">
                    <IconHeadset className="size-3.5" /> Support
                </Link>
            </Button>
            <Button asChild>
                <Link href="/dashboard/v2/calls/new">
                    <Plus className="size-3.5" /> New call
                </Link>
            </Button>
        </div>
    );
}

export default function DashboardIndex({ stats, recent_appointments, recent_tickets = [] }: Props): ReactElement {
    return (
        <>
            <Head title="Dashboard" />
            <Shell breadcrumbs={[{ label: 'Dashboard' }]} title="Dashboard" actions={<HeaderActions />}>
                {(
                    [
                        ['Today', <TodayRow key="today" stats={stats} />],
                        ['This month', <MonthRow key="month" stats={stats} />],
                        ['Customers and money', <GrowthRow key="growth" stats={stats} />],
                    ] as const
                ).map(([heading, row], i) => (
                    <section key={heading} className={i === 0 ? '' : 'mt-6'} aria-label={heading}>
                        <h2 className="mb-2.5 text-sm font-semibold text-[hsl(var(--v2-fg))]">{heading}</h2>
                        {row}
                    </section>
                ))}
                <RevenueCard revenueByDay={stats.revenue_by_day} />
                <div className="mt-6">
                    <CallIntakeChart />
                </div>
                <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <StatusCard breakdown={stats.status_breakdown} />
                    <TopServicesCard services={stats.top_services} />
                    <ProsCard stats={stats} />
                </div>
                <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <RecentAppointmentsCard appointments={recent_appointments} />
                    <RecentTicketsCard tickets={recent_tickets} />
                </div>
            </Shell>
        </>
    );
}
