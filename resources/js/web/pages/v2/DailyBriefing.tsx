import { useState, type ReactElement } from 'react';
import { Clock } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { BUSINESS_TIME_ZONE } from '@/lib/formatters';
import { timeOfDay } from '@/components/dashboard/utils';
import { NoCompanyState } from '@/components/shared/NoCompanyState';
import { RankCard, type RankSummary } from '@/components/shared/RankCard';
import { usePageProps, usePageFlag } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import { ActiveQuests, BriefStats, ComingUp, ToCloseCard } from '@/web/components/daily-brief/BriefParts';
import type { Appt, Quest, Stats, ToClose } from '@/web/components/daily-brief/types';

function Brief(): ReactElement {
    const stats = usePageProps<Stats>('stats', {});
    const upcoming = usePageProps<Appt[]>('upcoming-appointments', []);
    const rankSummary = usePageProps<RankSummary>('rank-summary', {});
    const activeQuests = usePageProps<Quest[]>('active-quests', []);
    const toClose = usePageProps<ToClose[]>('to-close', []);
    const toCloseCount = usePageProps<number>('to-close-count', 0);
    return (
        <>
            <ToCloseCard initial={toClose} total={toCloseCount} />
            <BriefStats stats={stats} />
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <ComingUp upcoming={upcoming} />
                <div className="space-y-4">
                    <RankCard rank={rankSummary} compact />
                    {activeQuests.length > 0 ? <ActiveQuests quests={activeQuests} /> : null}
                </div>
            </div>
        </>
    );
}

/** The day where the business is, as every time on the page is. */
const todayWhereTheBusinessIs = (): string =>
    new Intl.DateTimeFormat('en-US', {
        timeZone: BUSINESS_TIME_ZONE,
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    }).format(new Date());

export default function DailyBriefingV2({ user, profileContext }: PortalPageProps): ReactElement {
    const noCompany = usePageFlag('no-company');
    const [today] = useState(todayWhereTheBusinessIs);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="daily-briefing"
            title="Daily brief"
            subtitle={`${timeOfDay()}${user?.first_name ? `, ${user.first_name}` : ''}. ${today}.`}
            actions={
                <Button variant="outline" asChild>
                    <a href="/portal/contractor/end-of-day">
                        <Clock className="h-4 w-4" />
                        End of day summary
                    </a>
                </Button>
            }
        >
            {noCompany ? <NoCompanyState title="Set up your company to see your daily brief" /> : <Brief />}
        </PageShell>
    );
}
