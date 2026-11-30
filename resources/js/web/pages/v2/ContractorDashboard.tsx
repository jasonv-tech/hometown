import type { ReactElement } from 'react';
import React from 'react';
import type { RankSummary } from '@/components/shared/RankCard';
import { IconCalendarEvent, IconShare2, IconUserPlus } from '@/components/icons';
import { PageShell } from '@/components/layouts/PageShell';
import { BentoGrid } from '@/components/shared/bento';
import {
    AiBriefBlock,
    CalendarPeekBlock,
    EarningsBlock,
    HeroBlock,
    JobsInProgressBlock,
    QuickStartRow,
    RecentLeadsBlock,
    ReviewsBlock,
    TasksBlock,
    copyBookingLink,
    isUnderWay,
    useDashboardAiSummary,
    type AppointmentLite,
    type HeroAction,
    type QuickStartItem,
    type ReviewLite,
} from '@/components/dashboard';
import { usePageProps } from '@/hooks/usePageProps';
import type { WeekAhead } from '@/components/dashboard/contractor/CalendarPeekBlock';
import type { PortalPageProps } from '@/types/user';
import { AiAssistantBar } from '@/web/components/shared/AiAssistantBar';
import {
    NO_CRM,
    NO_STATS,
    quickStartOf,
    todayFigures,
    type CrmData,
    type SetupProgressPayload,
    type StatsData,
} from '@/web/components/pro-home/homeData';
import { KpiRow } from '@/web/components/pro-home/KpiRow';
import { TodayLine, VerificationNotice } from '@/web/components/pro-home/TodayLine';

// Hands a question to the assistant bar on this page; /portal/chat is the customer's.
const askHomie = (prompt: string): void => {
    window.dispatchEvent(new CustomEvent('homie:prompt', { detail: prompt, cancelable: true }));
};

const NO_JOBS: AppointmentLite[] = [];
const NO_REVIEWS: ReviewLite[] = [];

const SUGGESTIONS = [
    {
        label: 'Follow up',
        onClick: () => {
            askHomie('Which of my recent leads should I follow up with first?');
        },
    },
    {
        label: 'Growth tips',
        onClick: () => {
            askHomie('What can I do this month to get more jobs?');
        },
    },
    { label: 'Daily brief', href: '/portal/contractor/daily-briefing' },
];

function heroActions(verified: boolean, bookingUrl: string | null): HeroAction[] {
    return [
        {
            label: 'Schedule a job',
            href: '/portal/contractor/quick-schedule',
            icon: <IconCalendarEvent size={14} stroke={2} />,
        },
        {
            label: 'Share booking link',
            onClick: () => {
                void copyBookingLink(bookingUrl);
            },
            icon: <IconShare2 size={14} stroke={1.75} />,
        },
        // Invites open once the pro is verified; until then the next step is getting verified.
        verified
            ? {
                  label: 'Invite a customer',
                  href: '/portal/contractor/invites?new=1',
                  icon: <IconUserPlus size={14} stroke={1.75} />,
              }
            : {
                  label: 'Verify your identity',
                  href: '/portal/contractor/verification',
                  icon: <IconUserPlus size={14} stroke={1.75} />,
              },
    ];
}

/** The tiles under the greeting; what a new pro has to do comes first, above the tiles still empty for them. */
function HomeTiles({ items }: { items: QuickStartItem[] }): ReactElement {
    const stats = usePageProps<StatsData>('stats', NO_STATS);
    const upcoming = usePageProps<AppointmentLite[]>('upcoming-appointments', NO_JOBS);
    const pastDue = usePageProps<AppointmentLite[]>('past-due-appointments', NO_JOBS);
    const recentReviews = usePageProps<ReviewLite[]>('recent-reviews', NO_REVIEWS);
    const crm = usePageProps<CrmData>('crm', NO_CRM);
    // The same rank the daily brief shows, read from the server; the page has no XP numbers of its own.
    const rankSummary = usePageProps<RankSummary>('rank-summary', {});
    const weekAhead = usePageProps<WeekAhead | null>('week-ahead', null);
    // The next one still to come: a job from earlier today, not yet closed, or one already under way is not "next".
    const nextJob = upcoming.find((job) => !job.earlier_today && !isUnderWay(job.status));
    const pastDueCount = stats.pastDue ?? pastDue.length;
    const setupLeft = items.filter((item) => !item.done).length;
    return (
        <>
            {setupLeft > 0 ? (
                <QuickStartRow items={items} rank={rankSummary} questsHref="/portal/contractor/quests" />
            ) : null}
            <KpiRow stats={stats} crm={crm} nextJob={nextJob} pastDueCount={pastDueCount} />
            <EarningsBlock stats={stats} />
            <JobsInProgressBlock items={upcoming} pastDue={pastDue} pastDueCount={pastDueCount} />
            <CalendarPeekBlock items={upcoming} weekAhead={weekAhead} todayCount={stats.todayAll} />
            <RecentLeadsBlock leads={crm.recent_leads ?? []} />
            <TasksBlock tasks={crm.tasks_due ?? []} overdue={crm.tasks_overdue_count ?? 0} setupLeft={setupLeft} />
            <ReviewsBlock
                rating={stats.averageRating ?? null}
                total={stats.totalReviews ?? recentReviews.length}
                recent={recentReviews}
            />
        </>
    );
}

/** "Good morning, Dana": the dashboard greets the pro by name, by the time of day where they are. */
function greetingFor(firstName: string | undefined): string {
    const hour = new Date().getHours();
    const part = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
    return firstName ? `${part}, ${firstName}` : part;
}

export default function ContractorDashboardV2({ user, profileContext }: PortalPageProps): ReactElement {
    const stats = usePageProps<StatsData>('stats', NO_STATS);
    const upcoming = usePageProps<AppointmentLite[]>('upcoming-appointments', NO_JOBS);
    const pastDue = usePageProps<AppointmentLite[]>('past-due-appointments', NO_JOBS);
    const setupProgress = usePageProps<SetupProgressPayload | QuickStartItem[] | null>('setup-progress', null);
    const bookingUrl = usePageProps<string>('booking-url', '') || null;

    React.useEffect(() => {
        document.body.dataset['portal'] = 'contractor';
    }, []);

    const aiSummary = useDashboardAiSummary('/portal/contractor/api/assistant/summary');
    const items = quickStartOf(setupProgress);
    const verification = user?.contractor_verification_status ?? 'verified';
    const verified = verification === 'verified';

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-dashboard"
            // The setup steps are in Setup on this page; the sidebar does not list them again.
            sidebarFooter={items.some((item) => !item.done) ? false : undefined}
        >
            {verified ? null : <VerificationNotice status={verification} />}
            <BentoGrid>
                {/* Scheduling is the greeting's first button: the bar above it does not say it again. */}
                <HeroBlock
                    col={{ base: 12, xl: 7 }}
                    title={greetingFor(user?.first_name)}
                    subtitle={<TodayLine figures={todayFigures(stats, upcoming, pastDue)} />}
                    actions={heroActions(verified, bookingUrl)}
                />
                <AiBriefBlock summary={aiSummary} suggestions={SUGGESTIONS} />
                <HomeTiles items={items} />
            </BentoGrid>

            {/* Room for the floating assistant, so it never covers the last row. */}
            <div aria-hidden className="h-28" />
            <AiAssistantBar />
        </PageShell>
    );
}
