import type { ReactElement } from 'react';
import { MessageCircle, Calendar, Target, Star, Briefcase, Wrench } from 'lucide-react';

import { GuideSection, StepCard, DetailPanel, HighlightPanel } from '@/web/components/GuideSection';
import {
    ONBOARDING_SETUP_ITEMS,
    ONBOARDING_TIPS,
    RECEIVE_MORE_JOBS_TIPS,
    DAILY_BRIEF_TASKS,
} from '@/data/guide-sections';

interface SectionProps {
    isLoggedIn: boolean;
    highlighted?: boolean;
}

/** Onboarding. */
function ProContractorOnboarding({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="contractor_onboarding"
            title="Setting up as a pro"
            icon={<Star className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <p className="font-medium text-muted-foreground">
                    A new pro goes through a few short setup screens before their dashboard. A bar shows how far you
                    are, and each screen saves as you go.
                </p>
                <div className="grid gap-3 md:grid-cols-2">
                    <DetailPanel title="What you'll set up" items={ONBOARDING_SETUP_ITEMS} />
                    <DetailPanel title="How to complete it fast" items={ONBOARDING_TIPS} />
                </div>
                <HighlightPanel title="Open setup" text="Until setup is finished, signing in brings you back to it.">
                    <div className="mt-3">
                        <a
                            className="text-sm font-semibold text-foreground hover:text-foreground/80"
                            href={isLoggedIn ? '/portal/contractor/onboarding' : '/login'}
                        >
                            {isLoggedIn ? 'Open setup' : 'Sign in'}
                        </a>
                    </div>
                </HighlightPanel>
            </div>
        </GuideSection>
    );
}

/** How you get jobs. */
function ProReceivingJobs({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="receiving_jobs"
            title="How you get jobs"
            icon={<Briefcase className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <p className="font-medium text-muted-foreground">
                    Once our team verifies you, customers book you through Homie, and Homie fits them into your hours.
                    You can also schedule your own jobs.
                </p>
                <div className="grid gap-3 md:grid-cols-2">
                    <DetailPanel title="To receive more jobs" items={RECEIVE_MORE_JOBS_TIPS} />
                    <DetailPanel
                        title="Where jobs appear"
                        text="Every job, booked by Homie or by you, is in Jobs. Open one to see its details and messages."
                        linkLabel={isLoggedIn ? 'Open Jobs' : 'Sign in'}
                        linkHref={isLoggedIn ? '/portal/contractor/projects' : '/login'}
                    />
                </div>
                <DetailPanel
                    title="Your starting point"
                    text="Your dashboard shows the day at a glance: jobs ahead, jobs to close, and money in."
                    linkLabel={isLoggedIn ? 'Open your dashboard' : 'Sign in'}
                    linkHref={isLoggedIn ? '/portal/contractor' : '/login'}
                />
            </div>
        </GuideSection>
    );
}

/** Daily Brief. */
function ProContractorDaily({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="contractor_daily"
            title="Daily brief"
            icon={<Star className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <p className="font-medium text-muted-foreground">
                    The daily brief is your morning look at the day: today’s jobs, your goals and your quests.
                </p>
                <div className="grid gap-3 md:grid-cols-2">
                    <DetailPanel title="What to do daily" items={DAILY_BRIEF_TASKS} />
                    <DetailPanel
                        title="Open it"
                        text="It is in the menu, under Overview."
                        linkLabel={isLoggedIn ? 'Open Daily brief' : 'Sign in'}
                        linkHref={isLoggedIn ? '/portal/contractor/daily-briefing' : '/login'}
                    />
                </div>
                <DetailPanel
                    title="End of day (wrap up)"
                    text="At the end of the day, see what you closed and what is booked for tomorrow."
                    linkLabel={isLoggedIn ? 'Open End of day' : 'Sign in'}
                    linkHref={isLoggedIn ? '/portal/contractor/end-of-day' : '/login'}
                />
            </div>
        </GuideSection>
    );
}

/** Projects. */
function ProContractorProjects({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="contractor_projects"
            title="Jobs"
            icon={<Wrench className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <StepCard
                    num={1}
                    icon={<Wrench className="h-5 w-5 text-foreground" />}
                    title="Open Jobs"
                    href={isLoggedIn ? '/portal/contractor/projects' : '/login'}
                    hrefLabel={isLoggedIn ? 'Open Jobs' : 'Sign in'}
                >
                    Every job, from booked to done. Filter it to see what is coming up or what is left to close.
                </StepCard>
                <StepCard
                    num={2}
                    icon={<MessageCircle className="h-5 w-5 text-foreground" />}
                    title="Message the customer"
                >
                    Open a job to see the customer’s details and write to them.
                </StepCard>
                <StepCard
                    num={3}
                    icon={<MessageCircle className="h-5 w-5 text-foreground" />}
                    title="Use the Messages page (optional)"
                    href={isLoggedIn ? '/portal/contractor/messages' : '/login'}
                    hrefLabel={isLoggedIn ? 'Open Messages' : 'Sign in'}
                >
                    All your conversations are also on the Messages page. The job itself is where you move it along.
                </StepCard>
                <StepCard num={4} icon={<Target className="h-5 w-5 text-foreground" />} title="Update the job status">
                    As you go: on the way, arrived, in progress, done. Your customer sees each step, and a done job can
                    be rated.
                </StepCard>
            </div>
        </GuideSection>
    );
}

/** Calendar. */
function ProContractorCalendar({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="contractor_calendar"
            title="Calendar and availability"
            icon={<Calendar className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <p className="font-medium text-muted-foreground">
                    Homie books customers only into the days and hours on your Calendar, so keep them true.
                </p>
                <div className="grid gap-3 md:grid-cols-2">
                    <DetailPanel
                        title="Days off"
                        text="Mark the days you can’t work, and nobody is booked into them."
                    />
                    <DetailPanel
                        title="Open Calendar"
                        linkLabel={isLoggedIn ? 'Open Calendar' : 'Sign in'}
                        linkHref={isLoggedIn ? '/portal/contractor/calendar' : '/login'}
                    />
                </div>
                <HighlightPanel
                    title="Something came up?"
                    text="Block the time on your Calendar right away, and move or cancel any job already in it from Jobs."
                />
            </div>
        </GuideSection>
    );
}

export function ContractorSections({
    isLoggedIn,
    highlightSectionId,
}: {
    isLoggedIn: boolean;
    highlightSectionId: string | null;
}): ReactElement {
    return (
        <>
            <ProContractorOnboarding
                isLoggedIn={isLoggedIn}
                highlighted={highlightSectionId === 'contractor_onboarding'}
            />
            <ProReceivingJobs isLoggedIn={isLoggedIn} highlighted={highlightSectionId === 'receiving_jobs'} />
            <ProContractorDaily isLoggedIn={isLoggedIn} highlighted={highlightSectionId === 'contractor_daily'} />
            <ProContractorProjects isLoggedIn={isLoggedIn} highlighted={highlightSectionId === 'contractor_projects'} />
            <ProContractorCalendar isLoggedIn={isLoggedIn} highlighted={highlightSectionId === 'contractor_calendar'} />
        </>
    );
}
