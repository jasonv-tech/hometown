import type { ReactElement } from 'react';
/**
 * Individual content sections for the Platform Guide page.
 * Each function renders one collapsible/scrollable section.
 */
import { BookOpen, CheckCircle2, MessageCircle, Calendar, Target, Shield, Star } from 'lucide-react';

import { GuideSection, StepCard, InfoCard, DetailPanel, HighlightPanel } from '@/web/components/GuideSection';
import {
    ROLE_CONTRACTOR,
    OVERVIEW_CARDS,
    GETTING_STARTED_STEPS,
    APPOINTMENT_STATUSES,
    BOOKING_WHAT_TO_INCLUDE,
    BOOKING_EXAMPLE_MESSAGE,
} from '@/data/guide-sections';
import type { GuideRole } from '@/data/guide-sections';

// Props shared across sections

interface SectionProps {
    isLoggedIn: boolean;
    highlighted?: boolean;
}

interface RoleSectionProps extends SectionProps {
    activeRole: GuideRole;
}

// Overview

export function OverviewSection({ isLoggedIn, activeRole, highlighted }: RoleSectionProps): ReactElement {
    return (
        <section id="overview" className="scroll-mt-28">
            <div className="mb-4 flex items-center gap-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                    <BookOpen className="h-5 w-5" />
                </div>
                <h2 className="text-2xl font-semibold text-foreground">Overview</h2>
            </div>
            <div className={highlighted ? 'rounded-xl p-1 ring-2 ring-ring/40' : ''}>
                <div className="space-y-3">
                    <div className="grid gap-3 md:grid-cols-3">
                        {OVERVIEW_CARDS.map((card) => (
                            <InfoCard
                                key={card.title}
                                icon={<card.icon className="h-5 w-5" />}
                                iconColor={card.iconColor}
                                title={card.title}
                                description={card.description}
                                linkLabel={card.linkLabel(isLoggedIn)}
                                linkHref={card.href(isLoggedIn, activeRole)}
                            />
                        ))}
                    </div>

                    <div className="rounded-xl bg-muted p-5 text-foreground">
                        <div className="flex items-center gap-2">
                            <Shield className="h-5 w-5" />
                            <p className="font-semibold">What is public and what is yours</p>
                        </div>
                        <p className="mt-2 text-sm text-muted-foreground">
                            This guide is open to anyone. Your appointments, jobs, messages and settings are behind your
                            sign-in.
                        </p>
                        <p className="mt-2 text-sm text-muted-foreground">
                            The chat on the home page works without an account. Your own chats and bookings are in your
                            account.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    );
}

// Getting started

export function GettingStartedSection({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <section id="getting_started" className="scroll-mt-28">
            <div className="mb-4 flex items-center gap-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                    <Star className="h-5 w-5" />
                </div>
                <h2 className="text-2xl font-semibold text-foreground">Getting started</h2>
            </div>
            <div
                className={[
                    'space-y-4 rounded-xl border border-border bg-card p-6',
                    highlighted ? 'ring-2 ring-ring/40' : '',
                ].join(' ')}
            >
                {GETTING_STARTED_STEPS.map((s) => (
                    <StepCard
                        key={s.num}
                        num={s.num}
                        icon={<s.icon className="h-5 w-5 text-foreground" />}
                        title={s.title}
                        href={s.href(isLoggedIn)}
                        hrefLabel={s.hrefLabel(isLoggedIn)}
                    >
                        {s.body}
                    </StepCard>
                ))}
            </div>
        </section>
    );
}

// Booking with AI (client only)

export function BookingSection({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="booking"
            title="Booking by chat"
            icon={<MessageCircle className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <p className="font-medium text-muted-foreground">
                    To book, tell Homie what you need, the way you would tell a neighbor.
                </p>

                <div className="grid gap-3 md:grid-cols-2">
                    <DetailPanel title="What to include" items={BOOKING_WHAT_TO_INCLUDE} />
                    <div className="rounded-lg border border-border bg-muted p-4">
                        <p className="font-semibold text-foreground">Example message</p>
                        <div className="mt-2 rounded-lg border border-border bg-card p-3 text-sm text-muted-foreground">
                            {BOOKING_EXAMPLE_MESSAGE}
                        </div>
                    </div>
                </div>

                <HighlightPanel
                    title="After you chat"
                    text="Homie gives you a price range and a pro’s open times, and books the time you pick. Then you follow it in Appointments."
                >
                    {/* Signed out, one way in; signed in, the two places it names. */}
                    <div className="mt-3 flex flex-wrap gap-4">
                        {isLoggedIn ? (
                            <>
                                <a
                                    className="text-sm font-semibold text-foreground hover:text-foreground/80"
                                    href="/portal/chat"
                                >
                                    Open Chat
                                </a>
                                <a
                                    className="text-sm font-semibold text-foreground hover:text-foreground/80"
                                    href="/portal/client/appointments"
                                >
                                    Open Appointments
                                </a>
                            </>
                        ) : (
                            <a className="text-sm font-semibold text-foreground hover:text-foreground/80" href="/login">
                                Sign in
                            </a>
                        )}
                    </div>
                </HighlightPanel>
            </div>
        </GuideSection>
    );
}

// Tracking & Messages

export function TrackingSection({ isLoggedIn, activeRole, highlighted }: RoleSectionProps): ReactElement {
    const listHref = isLoggedIn
        ? activeRole === ROLE_CONTRACTOR
            ? '/portal/contractor/projects'
            : '/portal/client/appointments'
        : '/login';

    return (
        <GuideSection
            id="tracking"
            title="Tracking and messages"
            icon={<Calendar className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <StepCard
                    num={1}
                    icon={<Calendar className="h-5 w-5 text-foreground" />}
                    title="Open your list (appointments or jobs)"
                    href={listHref}
                    hrefLabel={isLoggedIn ? 'Open list' : 'Sign in'}
                >
                    Each row shows the service, who is doing it, and where it stands.
                </StepCard>
                <StepCard
                    num={2}
                    icon={<MessageCircle className="h-5 w-5 text-foreground" />}
                    title="Open details to view messages"
                    href={listHref}
                    hrefLabel={isLoggedIn ? 'Open details' : 'Sign in'}
                >
                    The details show the messages and updates. A pro writes to the customer and moves the job along from
                    there.
                </StepCard>
                {activeRole === ROLE_CONTRACTOR && (
                    <DetailPanel
                        title="Pros: the Messages page"
                        text="Every conversation with your customers is also in one place, on the Messages page."
                        linkLabel={isLoggedIn ? 'Open Messages' : 'Sign in'}
                        linkHref={isLoggedIn ? '/portal/contractor/messages' : '/login'}
                    />
                )}
                <StepCard num={3} icon={<CheckCircle2 className="h-5 w-5 text-foreground" />} title="Completion">
                    A finished job stays in the list as Completed, and one called off as Cancelled.
                </StepCard>
            </div>
        </GuideSection>
    );
}

// Appointment Statuses

export function StatusesSection({ highlighted }: { highlighted?: boolean }): ReactElement {
    return (
        <GuideSection
            id="statuses"
            title="Appointment statuses"
            icon={<Target className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="rounded-xl border border-border bg-card p-6">
                <p className="font-medium text-muted-foreground">Each appointment shows where it stands:</p>
                <div className="mt-4 grid gap-3 md:grid-cols-2">
                    {APPOINTMENT_STATUSES.map((s) => (
                        <div
                            key={s.label}
                            className={[
                                'rounded-lg border border-border bg-muted p-4',
                                s.wide ? 'md:col-span-2' : '',
                            ].join(' ')}
                        >
                            <p className="font-semibold text-foreground">{s.label}</p>
                            <p className="mt-1 text-sm text-muted-foreground">{s.description}</p>
                        </div>
                    ))}
                </div>
            </div>
        </GuideSection>
    );
}

// Gamification (contractor only)
