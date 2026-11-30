import type { ReactElement } from 'react';
/**
 * Individual content sections for the Platform Guide page.
 * Each function renders one collapsible/scrollable section.
 */
import { Trophy, Settings, Shield } from 'lucide-react';

import { GuideSection, InfoCard, HighlightPanel, FaqItem } from '@/web/components/GuideSection';
import { ACCOUNT_FAQ } from '@/data/guide-sections';

// Props shared across sections

interface SectionProps {
    isLoggedIn: boolean;
    highlighted?: boolean;
}

export function GamificationSection({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="gamification"
            title="Quests and XP"
            icon={<Trophy className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <div className="grid gap-3 md:grid-cols-3">
                    <InfoCard
                        icon={null}
                        title="XP and level"
                        description="Pros earn XP by finishing quests, and their level rises with it."
                    />
                    <InfoCard
                        icon={null}
                        title="Quests"
                        description="Quests are tasks that earn XP. Some open once you finish the ones before them."
                    />
                    <InfoCard
                        icon={null}
                        title="Badges and rank"
                        description="Badges and rank show how far you have come."
                    />
                </div>

                <HighlightPanel
                    bgClass="bg-emerald-50 dark:bg-emerald-950"
                    borderClass="border-emerald-200 dark:border-emerald-800"
                    titleClass="text-emerald-900 dark:text-emerald-300"
                    textClass="text-emerald-900/80 dark:text-emerald-400"
                    title="Where to see it"
                    text="Quests and the daily brief show your XP, level and progress."
                >
                    <div className="mt-3 flex flex-wrap gap-2">
                        {[
                            { label: 'Open Quests', href: '/portal/contractor/quests' },
                            { label: 'Open Daily brief', href: '/portal/contractor/daily-briefing' },
                            { label: 'Your account', href: '/portal/account' },
                        ].map((link) => (
                            <a
                                key={link.href}
                                className="text-sm font-semibold text-emerald-800 hover:opacity-80 dark:text-emerald-300"
                                href={isLoggedIn ? link.href : '/login'}
                            >
                                {isLoggedIn ? link.label : 'Sign in'}
                            </a>
                        ))}
                    </div>
                </HighlightPanel>
            </div>
        </GuideSection>
    );
}

// Account & Profile

export function AccountSection({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="account"
            title="Account and profile"
            icon={<Settings className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-3 rounded-xl border border-border bg-card p-6">
                {ACCOUNT_FAQ.map((item) => (
                    <FaqItem key={item.question} question={item.question} answer={item.answer} />
                ))}
                {/* The way in, as a button under the questions rather than a link floating below them. */}
                <div className="pt-2">
                    <a
                        className="inline-flex h-9 items-center rounded-lg border border-border bg-background px-4 text-sm font-semibold text-foreground transition-colors hover:bg-muted"
                        href={isLoggedIn ? '/portal/account' : '/login'}
                    >
                        {isLoggedIn ? 'Open your account' : 'Sign in'}
                    </a>
                </div>
            </div>
        </GuideSection>
    );
}

// Help & Support

export function SupportSection({ highlighted }: { highlighted?: boolean }): ReactElement {
    return (
        <GuideSection
            id="support"
            title="Help and support"
            icon={<Shield className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-3 rounded-xl border border-border bg-card p-6">
                <div className="grid gap-3 md:grid-cols-2">
                    <InfoCard
                        icon={null}
                        title="Contact"
                        description="Write to our team about anything."
                        linkLabel="Open Contact"
                        linkHref="/contact"
                    />
                    <InfoCard
                        icon={null}
                        title="Support"
                        description="Open a ticket about your account or a job, and follow our answer there."
                        linkLabel="Open Support"
                        linkHref="/support"
                    />
                </div>
                <div className="rounded-lg bg-muted p-4 text-foreground">
                    <p className="font-semibold">Account removal</p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        To delete your account, ask for a link by email. The link confirms it.
                    </p>
                    <div className="mt-3">
                        <a
                            className="text-sm font-semibold text-foreground hover:text-foreground/80"
                            href="/account-deletion"
                        >
                            Delete your account
                        </a>
                    </div>
                </div>
            </div>
        </GuideSection>
    );
}
