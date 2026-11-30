import type { ReactElement, ReactNode } from 'react';
import { IconCalendarEvent, IconFileText, IconReceipt, IconSearch } from '@/components/icons';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { BentoGrid, type CompanyLite } from '@/components/shared/bento';
import { clientNavGroups } from '@/components/layouts/clientNav';
import {
    ActivityFeedBlock,
    BecomeContractorBlock,
    ConnectedProsBlock,
    FavoriteProsBlock,
    FinishJoiningBlock,
    HeroBlock,
    NextAppointmentBlock,
    OutstandingInvoicesBlock,
    PendingReviewsBlock,
    RebookServicesBlock,
    type AppointmentLite,
    type ConnectedCompany,
    type HeroAction,
    type PendingInvite,
} from '@/components/dashboard';
import { usePageProps } from '@/hooks/usePageProps';
import { clientMaturity, type ClientMaturity } from '@/hooks/useClientMaturity';
import type { PortalPageProps } from '@/types/user';
import { ClientAssistantBar } from '@/web/components/shared/ClientAssistantBar';

interface InvoiceLite {
    id: number;
    number: string;
    total: number | string;
    due_at: string | null;
    status: string;
    company?: CompanyLite | null;
}

interface Stats {
    upcoming: number;
    completed: number;
    pending_reviews: number;
    outstanding_total: number;
    spend_ytd: number;
}

const NO_STATS: Stats = { upcoming: 0, completed: 0, pending_reviews: 0, outstanding_total: 0, spend_ytd: 0 };

type Maturity = ClientMaturity;

/**
 * The greeting's second line, from the customer's actual situation. Someone a pro invited already has their pro, so
 * they are not asked to find one.
 */
interface Situation {
    hasUpcoming: boolean;
    stats: Stats;
    pendingInvite: PendingInvite | null;
    connected: ConnectedCompany[];
    maturity: Maturity;
}

function heroSubtitle({ hasUpcoming, stats, pendingInvite, connected, maturity }: Situation): ReactNode {
    if (hasUpcoming) {
        // Counted by the server: the list stops at six.
        return (
            <>
                {stats.upcoming <= 1
                    ? 'You have an appointment coming up.'
                    : `You have ${String(stats.upcoming)} appointments coming up.`}{' '}
                We’ll keep you posted.
            </>
        );
    }
    if (pendingInvite) {
        return pendingInvite.accept_url
            ? `One step left: accept the invitation from ${pendingInvite.company_name ?? 'your pro'}.`
            : 'One step left: verify your email.';
    }
    const only = connected.length === 1 ? connected[0] : undefined;
    if (connected.length > 0) return `You’re connected with ${only ? only.name : `${String(connected.length)} pros`}.`;
    return maturity === 'new'
        ? 'Welcome. Tell us what you need done, and we’ll find a local pro.'
        : 'Need something fixed, cleaned, or installed? Tell us what you need.';
}

/** Finding a pro is the bar's button and the next-visit card's; the hero does not say it a third time. */
function heroActions(hasAPro: boolean, pendingInvite: PendingInvite | null): HeroAction[] {
    // Outlined while a step is left: the card below holds the one thing to do, and until then the quotes list is empty.
    const quotes: HeroAction[] = hasAPro
        ? [
              {
                  label: 'Your quotes',
                  href: '/portal/client/quotes',
                  icon: <IconFileText size={14} stroke={1.75} />,
                  variant: pendingInvite ? 'outline' : 'primary',
              },
          ]
        : [];
    return [
        ...quotes,
        // With no pro yet, the primary button is the bar's "Find a pro"; these stay quiet.
        {
            label: 'Your appointments',
            href: '/portal/client/appointments',
            icon: <IconCalendarEvent size={14} stroke={1.75} />,
            ...(hasAPro ? {} : { variant: 'outline' as const }),
        },
        { label: 'Your invoices', href: '/portal/client/invoices', icon: <IconReceipt size={14} stroke={1.75} /> },
    ];
}

/**
 * A customer invited by a pro came for that pro's work: their quotes come first, and the empty state waits on that pro.
 */
function proOf(
    pendingInvite: PendingInvite | null,
    connected: ConnectedCompany[],
): { joinedPro: string | null; hasAPro: boolean } {
    const only = connected.length === 1 ? (connected[0]?.name ?? null) : null;
    return { joinedPro: pendingInvite?.company_name ?? only, hasAPro: pendingInvite !== null || connected.length > 0 };
}

const canBecomeContractor = (profileContext: PortalPageProps['profileContext']): boolean =>
    !!(profileContext as { canBecomeContractor?: boolean } | null)?.canBecomeContractor;

function FindAPro({ hasAPro }: { hasAPro: boolean }): ReactElement {
    return (
        <Button
            asChild
            size="sm"
            variant={hasAPro ? 'outline' : 'default'}
            className={hasAPro ? 'h-8 gap-1.5' : 'h-8 gap-1.5 bg-portal-accent text-portal-accent-fg hover:opacity-90'}
        >
            <a href="/portal/chat?new=1">
                <IconSearch size={14} stroke={2} />
                Find a pro
            </a>
        </Button>
    );
}

/**
 * ClientDashboard, in the order a client thinks: what is next, what is owed (only when above 0), favorite pros and
 * past services to book again, what happened and the reviews pending. More in docs/internal/audit/ClientDashboard.tsx.md.
 */
export default function ClientDashboard({ user, profileContext }: PortalPageProps): ReactElement {
    const upcoming = usePageProps<AppointmentLite[]>('upcoming', []);
    const waiting = usePageProps<AppointmentLite | null>('waiting', null);
    const recentCompleted = usePageProps<AppointmentLite[]>('recent-completed', []);
    const pendingReviews = usePageProps<AppointmentLite[]>('pending-reviews', []);
    const outstandingInvoices = usePageProps<InvoiceLite[]>('outstanding-invoices', []);
    const favoriteCompanies = usePageProps<CompanyLite[]>('favorite-companies', []);
    const connectedCompanies = usePageProps<ConnectedCompany[]>('connected-companies', []);
    const pendingInvite = usePageProps<PendingInvite | null>('pending-invite', null);
    const stats = usePageProps<Stats>('stats', NO_STATS);

    const maturity = clientMaturity(stats.completed);
    const hasOutstanding = outstandingInvoices.length > 0;
    const { joinedPro, hasAPro } = proOf(pendingInvite, connectedCompanies);
    const hasHistory = !hasAPro || recentCompleted.length > 0;

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-dashboard"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            primaryAction={<FindAPro hasAPro={hasAPro} />}
        >
            <BentoGrid gap="comfortable">
                <HeroBlock
                    subtitle={heroSubtitle({
                        hasUpcoming: upcoming.length > 0,
                        stats,
                        pendingInvite,
                        connected: connectedCompanies,
                        maturity,
                    })}
                    actions={heroActions(hasAPro, pendingInvite)}
                />

                {/* The pros this account joined, or the step left to join one. */}
                <FinishJoiningBlock invite={pendingInvite} />
                <ConnectedProsBlock companies={connectedCompanies} />

                {/* What is next and, only when owed, what is owed. */}
                <NextAppointmentBlock
                    appt={upcoming[0]}
                    waiting={waiting}
                    maturity={maturity}
                    pro={hasAPro ? (joinedPro ?? 'your pro') : null}
                    wide={!hasOutstanding}
                />
                {hasOutstanding ? (
                    <OutstandingInvoicesBlock invoices={outstandingInvoices} total={stats.outstanding_total} />
                ) : null}

                {/* Favorites for one-click rebook, and past services. */}
                <FavoriteProsBlock companies={favoriteCompanies} />
                {hasHistory ? <RebookServicesBlock recentCompleted={recentCompleted} /> : null}

                {/* What just happened, and the reviews still owed. Someone who came with a pro and has no finished
                    work has nothing to review. */}
                <ActivityFeedBlock recentCompleted={recentCompleted} upcoming={upcoming} waiting={waiting} />
                {hasHistory || pendingReviews.length > 0 ? <PendingReviewsBlock items={pendingReviews} /> : null}

                {/* Soft upsell only if eligible. */}
                <BecomeContractorBlock canBecome={canBecomeContractor(profileContext)} />
            </BentoGrid>

            {/* Room for the floating assistant, the one way into Homie here, so it never covers the last row. */}
            <div aria-hidden className="h-28" />
            <ClientAssistantBar />
        </PageShell>
    );
}
