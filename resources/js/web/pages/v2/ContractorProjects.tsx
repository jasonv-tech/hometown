import { useMemo, useState, type ReactElement } from 'react';
import { AlertTriangle, Calendar, CheckCircle2, Clock, Plus } from 'lucide-react';
import { motion } from 'framer-motion';
import { PageShell } from '@/components/layouts/PageShell';
import { DataTable } from '@/components/ui/DataTable';
import { Drawer } from '@/components/ui/Drawer';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { usePageProps } from '@/hooks/usePageProps';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import type { PortalPageProps } from '@/types/user';
import { JobDrawerBody } from '@/web/components/jobs/JobDrawerBody';
import {
    FILTERS,
    NO_JOBS,
    columnsFor,
    filterFromUrl,
    matches,
    when,
    type Filter,
    type Job,
} from '@/web/components/jobs/jobsData';
import { PhoneJobList } from '@/web/components/jobs/PhoneJobList';

function FilterSelect({
    filter,
    onChange,
    className,
}: {
    filter: Filter;
    onChange: (value: string) => void;
    className: string;
}): ReactElement {
    return (
        <Select value={filter} onValueChange={onChange}>
            <SelectTrigger className={className} aria-label="Show">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {FILTERS.map((f) => (
                    <SelectItem key={f.value} value={f.value}>
                        {f.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

/** The cards count what each filter shows, so closing a job moves them at once. */
function JobCounts({ jobs }: { jobs: Job[] }): ReactElement {
    const count = (group: Filter): number => jobs.filter((job) => matches(job, group)).length;
    const toClose = count('past_due');
    return (
        <motion.div
            className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4"
            variants={fadeIn}
            initial="hidden"
            animate="visible"
        >
            <KpiStatCard label="Coming up" value={count('ahead')} icon={Calendar} accentColor="indigo" />
            <KpiStatCard
                label="To close"
                value={toClose}
                icon={AlertTriangle}
                accentColor={toClose > 0 ? 'amber' : 'emerald'}
            />
            <KpiStatCard label="Under way" value={count('under_way')} icon={Clock} accentColor="sky" />
            <KpiStatCard label="Completed" value={count('completed')} icon={CheckCircle2} accentColor="emerald" />
        </motion.div>
    );
}

/** The filter, kept in the URL so a reload or a shared link shows the same jobs. */
function useJobFilter(): [Filter, (value: string) => void] {
    const [filter, setFilter] = useState<Filter>(filterFromUrl);
    const change = (value: string): void => {
        setFilter(value as Filter);
        const url = new URL(window.location.href);
        if (value === 'all') url.searchParams.delete('status');
        else url.searchParams.set('status', value);
        window.history.replaceState(null, '', url);
    };
    return [filter, change];
}

const emptyFor = (filter: Filter): { title: string; description: string } =>
    filter === 'past_due'
        ? { title: 'Nothing to close', description: 'Every job whose time has passed is closed.' }
        : { title: 'No jobs here', description: 'Jobs you book show up here.' };

const ACTIONS = (
    <div className="flex flex-wrap items-center gap-2">
        <Button asChild>
            <a href="/portal/contractor/quick-schedule">
                <Plus className="h-4 w-4" />
                Schedule a job
            </a>
        </Button>
        <Button variant="outline" asChild>
            <a href="/portal/contractor/calendar">
                <Calendar className="h-4 w-4" />
                Calendar
            </a>
        </Button>
    </div>
);

function JobsBody({ initial }: { initial: Job[] }): ReactElement {
    const [jobs, setJobs] = useState(initial);
    const [filter, changeFilter] = useJobFilter();
    const [selected, setSelected] = useState<Job | null>(null);
    const filtered = useMemo(() => jobs.filter((job) => matches(job, filter)), [jobs, filter]);
    const columns = useMemo(() => columnsFor(setSelected), []);
    const empty = emptyFor(filter);

    const replaceJob = (updated: Job): void => {
        setJobs((prev) => prev.map((p) => (p.id === updated.id ? updated : p)));
        setSelected((prev) => (prev?.id === updated.id ? updated : prev));
    };

    return (
        <>
            <JobCounts jobs={jobs} />
            {filter === 'past_due' && filtered.length > 0 ? (
                <p className="mb-4 rounded-lg border border-border bg-muted px-4 py-3 text-sm text-foreground">
                    The time for these jobs has passed. Open each one and mark it done, or say it didn’t happen, so your
                    customers know where things stand.
                </p>
            ) : null}
            <motion.div variants={listStagger} initial="hidden" animate="visible">
                <motion.div variants={listItem} className="md:hidden">
                    <div className="mb-3">
                        <FilterSelect filter={filter} onChange={changeFilter} className="w-full" />
                    </div>
                    <PhoneJobList filtered={filtered} empty={empty} onSelect={setSelected} />
                </motion.div>
                {/* Wider screens: a table */}
                <motion.div variants={listItem} className="hidden md:block">
                    <DataTable
                        columns={columns}
                        data={filtered}
                        onRowClick={setSelected}
                        searchPlaceholder="Search customer or job"
                        rightActions={<FilterSelect filter={filter} onChange={changeFilter} className="w-[160px]" />}
                        emptyTitle={empty.title}
                        emptyDescription={empty.description}
                    />
                </motion.div>
            </motion.div>
            <Drawer
                open={selected !== null}
                onOpenChange={(open) => {
                    if (!open) setSelected(null);
                }}
                title={selected?.title ?? 'Job'}
                description={selected ? when(selected) : undefined}
            >
                {selected ? <JobDrawerBody job={selected} onChange={replaceJob} /> : null}
            </Drawer>
        </>
    );
}

export default function ContractorProjectsV2({ user, profileContext }: PortalPageProps): ReactElement {
    const jobs = usePageProps<Job[]>('projects', NO_JOBS);
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-projects"
            eyebrow="WORK"
            title="Jobs"
            subtitle="Every job, from booked to done."
            actions={ACTIONS}
        >
            <JobsBody initial={jobs} />
        </PageShell>
    );
}
