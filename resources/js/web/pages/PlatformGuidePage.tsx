import { useMemo, useState, type ReactElement } from 'react';
import type { User } from '@/types/user';
import { CheckCircle2 } from 'lucide-react';
import PublicLayout from '@/layouts/PublicLayout';

import GuideNavigation from '@/web/components/GuideNavigation';
import { ChecklistItem, GuideSection } from '@/web/components/GuideSection';
import { TourModal } from '@/web/components/GuideTour';
import {
    OverviewSection,
    GettingStartedSection,
    BookingSection,
    TrackingSection,
    StatusesSection,
} from '@/web/components/GuideSections';
import { AccountSection, GamificationSection, SupportSection } from '@/web/components/GuideMoreSections';
import { ContractorSections } from '@/web/components/GuideProSections';
import { ClientSections } from '@/web/components/GuideCustomerSections';
import { ROLE_CLIENT, ROLE_CONTRACTOR, getNavTopics, type GuideRole, type QuickStartItem } from '@/data/guide-sections';
import { getQuickStartItems, getTourSteps } from '@/data/guide-steps';
import { GuideFooter, GuideHero } from '@/web/components/guide/GuideFrame';
import { useActiveSection, useGuideProgress, useScrollProgress, useTour } from '@/web/components/guide/useGuideState';

/** The topic sections, in reading order; booking is the customer's and points are the pro's. */
function Sections({
    role,
    isLoggedIn,
    highlight,
    checklist,
}: {
    role: GuideRole;
    isLoggedIn: boolean;
    highlight: string | null;
    checklist: ReactElement;
}): ReactElement {
    const pro = role === ROLE_CONTRACTOR;
    return (
        <>
            <OverviewSection isLoggedIn={isLoggedIn} activeRole={role} highlighted={highlight === 'overview'} />
            <GettingStartedSection isLoggedIn={isLoggedIn} highlighted={highlight === 'getting_started'} />
            {checklist}
            {!pro && <BookingSection isLoggedIn={isLoggedIn} highlighted={highlight === 'booking'} />}
            <TrackingSection isLoggedIn={isLoggedIn} activeRole={role} highlighted={highlight === 'tracking'} />
            <StatusesSection highlighted={highlight === 'statuses'} />
            {pro && <GamificationSection isLoggedIn={isLoggedIn} highlighted={highlight === 'gamification'} />}
            <AccountSection isLoggedIn={isLoggedIn} highlighted={highlight === 'account'} />
            <SupportSection highlighted={highlight === 'support'} />
            {pro ? (
                <ContractorSections isLoggedIn={isLoggedIn} highlightSectionId={highlight} />
            ) : (
                <ClientSections isLoggedIn={isLoggedIn} highlightSectionId={highlight} />
            )}
        </>
    );
}

function Checklist({
    items,
    done,
    isLoggedIn,
    highlighted,
    onToggle,
}: {
    items: QuickStartItem[];
    done: Record<string, boolean | undefined>;
    isLoggedIn: boolean;
    highlighted: boolean;
    onToggle: (key: string) => void;
}): ReactElement {
    return (
        <GuideSection
            id="quickstart"
            title="Quick checklist"
            icon={<CheckCircle2 className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="grid gap-3">
                {items.map((item) => (
                    <ChecklistItem
                        key={item.key}
                        done={Boolean(done[item.key])}
                        onToggle={() => {
                            onToggle(item.key);
                        }}
                        title={item.title}
                        detail={item.detail}
                        href={item.href}
                        ctaLabel={item.requiresAuth && !isLoggedIn ? 'Sign in' : 'Open'}
                        showAuthBadge={item.requiresAuth && !isLoggedIn}
                    />
                ))}
            </div>
        </GuideSection>
    );
}

/** The checklist items that mention what the reader searched for. */
function matching(items: QuickStartItem[], query: string): QuickStartItem[] {
    const q = query.trim().toLowerCase();
    if (!q) return items;
    return items.filter((i) => `${i.title} ${i.detail} ${i.href}`.toLowerCase().includes(q));
}

export default function PlatformGuidePage({ user }: { user: User | null }): ReactElement {
    const isLoggedIn = Boolean(user);
    const signedInRole = user ? (user.is_contractor ? ROLE_CONTRACTOR : ROLE_CLIENT) : null;
    const { progress, toggleDone, setRole } = useGuideProgress(signedInRole);
    const activeRole = progress.role;
    const [query, setQuery] = useState('');
    const navTopics = useMemo(() => getNavTopics(activeRole), [activeRole]);
    const tourSteps = useMemo(() => getTourSteps(activeRole), [activeRole]);
    const quickStart = useMemo(
        () => matching(getQuickStartItems(activeRole, isLoggedIn), query),
        [activeRole, isLoggedIn, query],
    );
    const scrollProgress = useScrollProgress();
    const [activeSectionId, setActiveSectionId] = useActiveSection(navTopics);
    const tour = useTour(tourSteps, setActiveSectionId);
    const highlight = tour.highlightSectionId;

    // A new side starts at the top, with no tour running.
    const changeRole = (role: GuideRole): void => {
        setRole(role);
        setActiveSectionId('overview');
        tour.reset();
    };

    return (
        <PublicLayout>
            <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div className="grid gap-6 lg:grid-cols-12">
                    <GuideNavigation
                        activeRole={activeRole}
                        onRoleChange={changeRole}
                        query={query}
                        onQueryChange={setQuery}
                        navTopics={navTopics}
                        activeSectionId={activeSectionId}
                        onSectionClick={setActiveSectionId}
                        scrollProgress={scrollProgress}
                        onStartTour={tour.start}
                    />
                    <div className="space-y-10 lg:col-span-8 xl:col-span-9">
                        <GuideHero role={activeRole} />
                        <Sections
                            role={activeRole}
                            isLoggedIn={isLoggedIn}
                            highlight={highlight}
                            checklist={
                                <Checklist
                                    items={quickStart}
                                    done={progress.done}
                                    isLoggedIn={isLoggedIn}
                                    highlighted={highlight === 'quickstart'}
                                    onToggle={toggleDone}
                                />
                            }
                        />
                        <GuideFooter portalHref={signedInRole ? `/portal/${signedInRole}` : null} />
                    </div>
                </div>
            </div>
            {tour.open && (
                <TourModal
                    steps={tourSteps}
                    index={tour.index}
                    onPrev={tour.prev}
                    onNext={tour.next}
                    onClose={tour.close}
                />
            )}
        </PublicLayout>
    );
}
