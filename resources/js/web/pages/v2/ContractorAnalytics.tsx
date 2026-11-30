import { useMemo, type ReactElement } from 'react';
import { DollarSign, CheckCircle2, TrendingUp, XCircle } from 'lucide-react';
import { IconCurrencyDollar, IconStar } from '@/components/icons';
import { motion } from 'framer-motion';
import { fadeIn } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { ChartCard } from '@/components/ui/ChartCard';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { NoCompanyState } from '@/components/shared/NoCompanyState';
import { usePageProps, usePageFlag } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import type { EChartsOption } from 'echarts';
import EmptyState from '@/components/ui/EmptyState';
import { formatDate } from '@/lib/formatters';
import {
    currency,
    summaryOf,
    type Funnel,
    type JobsByStatus,
    type RatingPoint,
    type RevenuePoint,
    type Summary,
    type TopService,
} from '@/web/components/analytics/analyticsData';
import { JobsByStatusCard } from '@/web/components/analytics/JobsByStatusCard';
import { ServiceBreakdown } from '@/web/components/analytics/ServiceBreakdown';
import { useReportCharts } from '@/web/components/analytics/useReportCharts';
import { PeriodPicker } from '@/web/components/shared/PeriodPicker';

function Kpis({ summary, funnel }: { summary: Summary; funnel: Funnel }): ReactElement {
    const { unpricedJobs } = summary;
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <div className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                <KpiStatCard
                    label="Work done"
                    value={currency(summary.revenueTotal)}
                    // What the figure leaves out, as the home page says it.
                    sub={
                        unpricedJobs > 0
                            ? `${String(unpricedJobs)} finished ${unpricedJobs === 1 ? 'job has' : 'jobs have'} no price yet`
                            : undefined
                    }
                    icon={DollarSign}
                    accentColor="emerald"
                />
                <KpiStatCard label="Completed jobs" value={funnel.completed} icon={CheckCircle2} accentColor="indigo" />
                <KpiStatCard
                    label="Completion rate"
                    value={`${String(summary.conversionRate)}%`}
                    icon={TrendingUp}
                    accentColor="amber"
                />
                <KpiStatCard label="Cancelled" value={funnel.cancelled} icon={XCircle} accentColor="rose" />
            </div>
        </motion.div>
    );
}

/** One day of ratings is a dot, not a trend: it is said in words until there are two. */
function RatingTrend({ ratingTrend, option }: { ratingTrend: RatingPoint[]; option: EChartsOption }): ReactElement {
    const [only] = ratingTrend;
    const single = ratingTrend.length === 1 ? only : undefined;
    return (
        <ChartCard
            className="rounded-lg shadow-sm"
            title="Customer rating trend"
            subtitle="The average rating of each day in the period"
            option={ratingTrend.length > 1 ? option : null}
            empty={ratingTrend.length < 2}
            emptyTitle={single ? `${single.avg.toFixed(1)} stars so far` : 'No reviews yet'}
            emptyIcon={<IconStar size={24} stroke={1.75} />}
            emptyMessage={
                single
                    ? `From ${String(single.count)} ${single.count === 1 ? 'rating' : 'ratings'} on ${formatDate(single.date, { month: 'short', day: 'numeric' })}. The trend shows once there are ratings on two days.`
                    : 'Ratings show here once customers rate a job finished in this period.'
            }
        />
    );
}

interface ReportData {
    summary: Summary;
    services: TopService[];
    jobsByStatus: JobsByStatus;
    ratingTrend: RatingPoint[];
    charts: ReturnType<typeof useReportCharts>;
}

/** Finished work: the work over time beside where the jobs stand, the services, and the ratings. */
function FullReport({ summary, services, jobsByStatus, ratingTrend, charts }: ReportData): ReactElement {
    // Finished work with no price on it: bars at $0 say nothing.
    const noPrices = summary.finishedJobs > 0 && summary.revenueTotal === 0;
    return (
        <>
            <div className="grid grid-cols-1 gap-3 lg:grid-cols-3">
                <ChartCard
                    className="rounded-lg shadow-sm lg:col-span-2"
                    title="Work done over time"
                    subtitle="The price of the jobs finished each day"
                    option={summary.finishedJobs > 0 && !noPrices ? charts.revenueOption : null}
                    empty={summary.finishedJobs === 0 || noPrices}
                    emptyTitle={noPrices ? 'No prices yet' : undefined}
                    emptyIcon={noPrices ? <IconCurrencyDollar size={24} stroke={1.75} /> : undefined}
                    emptyMessage={
                        noPrices
                            ? 'The jobs finished in this period have no price yet. Add what you charged on each job’s page.'
                            : 'Finish a few jobs and they show up here.'
                    }
                />
                <JobsByStatusCard jobsByStatus={jobsByStatus} option={charts.statusOption} />
            </div>
            <div className="mt-6 grid grid-cols-1 gap-3 lg:grid-cols-3">
                <ServiceBreakdown
                    services={services}
                    otherJobs={summary.otherJobs}
                    otherRevenue={summary.otherRevenue}
                />
            </div>
            <div className="mt-6">
                <RatingTrend ratingTrend={ratingTrend} option={charts.ratingOption} />
            </div>
        </>
    );
}

function Report(data: ReportData): ReactElement {
    const { summary, services, jobsByStatus, ratingTrend } = data;
    const nothingFinished = summary.finishedJobs === 0 && services.length === 0 && ratingTrend.length === 0;
    if (!nothingFinished) return <FullReport {...data} />;
    // Nothing in the period at all: one panel, not four empty charts of different sizes.
    if (Object.keys(jobsByStatus).length === 0) {
        return (
            <EmptyState
                className="max-w-none"
                icon={<TrendingUp className="h-6 w-6" />}
                title="Not enough data yet"
                description="Finish a few jobs to see your reports here."
            />
        );
    }
    // Jobs, none finished yet: where they stand, and one panel for the rest instead of three empty charts.
    return (
        <div className="grid grid-cols-1 gap-3 lg:grid-cols-3">
            <JobsByStatusCard jobsByStatus={jobsByStatus} option={data.charts.statusOption} />
            <EmptyState
                className="max-w-none lg:col-span-2"
                icon={<TrendingUp className="h-6 w-6" />}
                title="Nothing finished in this period yet"
                description="Your reports fill in as you mark jobs done."
            />
        </div>
    );
}

function Reports(): ReactElement {
    const revenueSeries = usePageProps<RevenuePoint[]>('revenue-series', []);
    const jobsByStatus = usePageProps<JobsByStatus>('jobs-by-status', {});
    const funnel = usePageProps<Funnel>('funnel', { scheduled: 0, in_progress: 0, completed: 0, cancelled: 0 });
    const topServices = usePageProps<TopService[]>('top-services', []);
    const ratingTrend = usePageProps<RatingPoint[]>('rating-trend', []);
    // Most work done first, those with no price yet last, as the panel's Top services lists them.
    const services = useMemo(
        () => [...topServices].sort((a, b) => b.revenue - a.revenue || b.count - a.count),
        [topServices],
    );
    const summary = summaryOf(revenueSeries, services, funnel);
    const charts = useReportCharts(revenueSeries, jobsByStatus, ratingTrend);
    return (
        <>
            <Kpis summary={summary} funnel={funnel} />
            <Report
                summary={summary}
                services={services}
                jobsByStatus={jobsByStatus}
                ratingTrend={ratingTrend}
                charts={charts}
            />
        </>
    );
}

export default function ContractorAnalyticsV2({ user, profileContext }: PortalPageProps): ReactElement {
    const noCompany = usePageFlag('no-company');
    const period = usePageProps<string>('period', '30d');
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-analytics"
            title="Reports"
            subtitle="How the business did over the period you choose."
            actions={<PeriodPicker period={period} />}
        >
            {noCompany ? <NoCompanyState /> : <Reports />}
        </PageShell>
    );
}
