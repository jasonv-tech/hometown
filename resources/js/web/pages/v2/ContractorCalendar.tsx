import { useMemo, useState, type ReactElement } from 'react';
import { Calendar as CalendarIcon, Clock, AlertTriangle } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { NoCompanyState } from '@/components/shared/NoCompanyState';
import { usePageProps, usePageFlag } from '@/hooks/usePageProps';
import { businessDay } from '@/components/dashboard/utils';
import type { PortalPageProps } from '@/types/user';
import { AvailabilityTab } from '@/web/components/calendar/AvailabilityTab';
import {
    MONTH_NAMES,
    dateFromUrl,
    jobsByDay,
    markedDaysOf,
    toDateKey,
    type Availability,
    type Job,
} from '@/web/components/calendar/calendarData';
import { DayPanel, HoursCard } from '@/web/components/calendar/DayPanel';
import { MonthGrid } from '@/web/components/calendar/MonthGrid';
import { useAvailability, type AvailabilityForm } from '@/web/components/calendar/useAvailability';

const NO_JOBS: Job[] = [];

const firstOfMonth = (d: Date): Date => new Date(d.getFullYear(), d.getMonth(), 1);

/** The month on screen and the day picked, starting on the day the link names, or today. */
function useCalendarView() {
    const [today] = useState(() => new Date());
    const [selectedDate, setSelectedDate] = useState<Date>(() => dateFromUrl() ?? today);
    const [viewDate, setViewDate] = useState<Date>(() => firstOfMonth(selectedDate));
    return {
        today,
        selectedDate,
        setSelectedDate,
        viewDate,
        goToToday: () => {
            const now = new Date();
            setViewDate(firstOfMonth(now));
            setSelectedDate(now);
        },
        goToMonth: (step: -1 | 1) => {
            setViewDate((d) => new Date(d.getFullYear(), d.getMonth() + step, 1));
        },
    };
}

function Kpis({ jobs, viewDate, workDays }: { jobs: Job[]; viewDate: Date; workDays: number }): ReactElement {
    const monthPrefix = `${String(viewDate.getFullYear())}-${String(viewDate.getMonth() + 1).padStart(2, '0')}`;
    const jobsThisMonth = jobs.filter(
        (job) => job.scheduled_at && businessDay(job.scheduled_at).startsWith(monthPrefix),
    ).length;
    const toClose = jobs.filter((job) => job.past_due).length;
    return (
        // On a phone the two that ask for something; the work week shows in the calendar itself.
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
            <KpiStatCard
                label={`Jobs in ${String(MONTH_NAMES[viewDate.getMonth()])}`}
                value={jobsThisMonth}
                icon={CalendarIcon}
                accentColor="indigo"
            />
            <KpiStatCard
                label="To close"
                value={toClose}
                sub="past jobs not marked done"
                icon={AlertTriangle}
                accentColor={toClose > 0 ? 'amber' : 'emerald'}
                href={toClose > 0 ? '/portal/contractor/projects?status=past_due' : undefined}
            />
            <KpiStatCard
                label="Work days"
                value={workDays}
                sub="a week"
                icon={Clock}
                accentColor="sky"
                className="hidden sm:block"
            />
        </div>
    );
}

function CalendarTab({
    jobs,
    availability,
    form,
}: {
    jobs: Job[];
    availability: Availability;
    form: AvailabilityForm;
}): ReactElement {
    const view = useCalendarView();
    const jobsByDate = useMemo(() => jobsByDay(jobs), [jobs]);
    const markedByDate = useMemo(() => markedDaysOf(availability), [availability]);
    const selectedKey = toDateKey(view.selectedDate);
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible" className="space-y-3">
            <Kpis jobs={jobs} viewDate={view.viewDate} workDays={form.workDays.length} />
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:gap-3">
                <MonthGrid
                    viewDate={view.viewDate}
                    today={view.today}
                    selectedDate={view.selectedDate}
                    workDays={form.workDays}
                    jobsByDate={jobsByDate}
                    markedByDate={markedByDate}
                    onSelect={view.setSelectedDate}
                    onToday={view.goToToday}
                    onMonth={view.goToMonth}
                />
                <div className="space-y-4">
                    <DayPanel
                        selectedDate={view.selectedDate}
                        today={view.today}
                        workDay={form.workDays.includes(view.selectedDate.getDay())}
                        jobs={jobsByDate.get(selectedKey) ?? []}
                        marked={markedByDate.get(selectedKey) ?? []}
                    />
                    <HoursCard slots={form.slots} />
                </div>
            </div>
        </motion.div>
    );
}

function CalendarTabs({ availability, jobs }: { availability: Availability; jobs: Job[] }): ReactElement {
    const form = useAvailability(availability);
    const startTab = new URLSearchParams(window.location.search).get('availability') ? 'availability' : 'calendar';
    return (
        <Tabs defaultValue={startTab}>
            <TabsList className="shadow-sm">
                <TabsTrigger value="calendar">
                    <CalendarIcon className="h-4 w-4" />
                    Calendar
                </TabsTrigger>
                <TabsTrigger value="availability">
                    <Clock className="h-4 w-4" />
                    Availability
                </TabsTrigger>
            </TabsList>
            <TabsContent value="calendar" className="mt-6">
                <CalendarTab jobs={jobs} availability={availability} form={form} />
            </TabsContent>
            <TabsContent value="availability" className="mt-6 space-y-3">
                <AvailabilityTab form={form} />
            </TabsContent>
        </Tabs>
    );
}

export default function ContractorCalendarV2({ user, profileContext }: PortalPageProps): ReactElement {
    const noCompany = usePageFlag('no-company');
    const availability = usePageProps<Availability>('availability', { global: {} });
    const jobs = usePageProps<Job[]>('jobs', NO_JOBS);
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-calendar"
            eyebrow="WORK"
            title="Calendar"
            subtitle="Your jobs, and the days and hours you work."
        >
            {noCompany ? <NoCompanyState /> : <CalendarTabs availability={availability} jobs={jobs} />}
        </PageShell>
    );
}
