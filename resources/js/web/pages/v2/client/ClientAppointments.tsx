import { useMemo, useState, type ReactElement } from 'react';
import { Search, Star } from 'lucide-react';
import { IconCalendarEvent } from '@tabler/icons-react';
import { motion } from 'framer-motion';
import { fadeIn, listStagger } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import EmptyState from '@/components/ui/EmptyState';
import {
    AppointmentCard,
    matchesSearch,
    type AppointmentLite,
    type Stats,
} from '@/web/components/client-appointments/AppointmentCard';

type Tab = 'active' | 'completed' | 'cancelled';

const NO_STATS: Stats = { active: 0, completed: 0, cancelled: 0, total: 0, unreviewed: 0 };

const BOOK = (label: string): ReactElement => (
    <a href="/portal/chat?new=1" className="gap-2">
        <Star className="h-4 w-4" />
        {label}
    </a>
);

/** The tabs carry the counts; what is left to say is what the customer can do. */
function ReviewNudge({ unreviewed, onReview }: { unreviewed: number; onReview: () => void }): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            initial="hidden"
            animate="visible"
            className="flex flex-col gap-3 rounded-xl border border-border bg-card px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <p className="flex items-center gap-2 text-sm text-foreground">
                <Star className="h-4 w-4 shrink-0 text-primary" aria-hidden />
                {unreviewed === 1
                    ? 'One finished appointment to review.'
                    : `${String(unreviewed)} finished appointments to review.`}{' '}
                Your review helps your pro and other customers choose a pro.
            </p>
            <Button
                size="sm"
                variant="outline"
                className="h-9 shrink-0"
                onClick={() => {
                    onReview();
                }}
            >
                Leave a review
            </Button>
        </motion.div>
    );
}

/** A visit whose day passed without the pro closing it comes first: it is the one that needs attention. */
function WaitingForPro({ waiting }: { waiting: AppointmentLite[] }): ReactElement {
    return (
        <section className="mt-6" aria-labelledby="waiting-title">
            <h2 id="waiting-title" className="text-sm font-semibold text-foreground">
                Waiting for your pro
            </h2>
            <p className="mt-1 text-sm text-muted-foreground">
                {waiting.length === 1
                    ? 'The date of this appointment has passed and the pro hasn’t marked it done yet. Open it to send them a message.'
                    : 'The dates of these appointments have passed and they haven’t been marked done yet. Open one to send its pro a message.'}
            </p>
            <div className="mt-3 space-y-3">
                {waiting.map((a) => (
                    <AppointmentCard key={a.id} a={a} waiting />
                ))}
            </div>
        </section>
    );
}

function TabBar({
    tab,
    onTab,
    query,
    onQuery,
    stats,
}: {
    tab: Tab;
    onTab: (tab: Tab) => void;
    query: string;
    onQuery: (query: string) => void;
    stats: Stats;
}): ReactElement {
    return (
        <div className="mt-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <Tabs
                value={tab}
                onValueChange={(v) => {
                    onTab(v as Tab);
                }}
            >
                {/* Three equal tabs across a phone, so none is cut at the edge. */}
                <TabsList className="w-full sm:w-fit [&>*]:flex-1 [&>*]:px-2 sm:[&>*]:flex-none sm:[&>*]:px-3">
                    <TabsTrigger value="active">
                        Upcoming <span className="text-muted-foreground tabular-nums">{stats.active}</span>
                    </TabsTrigger>
                    <TabsTrigger value="completed">
                        Completed <span className="text-muted-foreground tabular-nums">{stats.completed}</span>
                    </TabsTrigger>
                    <TabsTrigger value="cancelled">
                        Cancelled <span className="text-muted-foreground tabular-nums">{stats.cancelled}</span>
                    </TabsTrigger>
                </TabsList>
            </Tabs>
            <div className="relative md:w-72">
                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    type="search"
                    placeholder="Search by pro or service…"
                    className="pl-9"
                    value={query}
                    onChange={(e) => {
                        onQuery(e.target.value);
                    }}
                />
            </div>
        </div>
    );
}

const EMPTY_LINE: Record<Tab, string> = {
    active: 'When you book a pro, the appointment shows up here.',
    completed: 'An appointment shows up here once the pro marks it done.',
    cancelled: 'Cancelled appointments show up here.',
};

function AppointmentList({
    tab,
    query,
    filtered,
    anyWaiting,
}: {
    tab: Tab;
    query: string;
    filtered: AppointmentLite[];
    anyWaiting: boolean;
}): ReactElement {
    if (filtered.length > 0) {
        return (
            <motion.div className="mt-4 space-y-3" variants={listStagger} initial="hidden" animate="visible">
                {filtered.map((a) => (
                    <AppointmentCard key={a.id} a={a} />
                ))}
            </motion.div>
        );
    }
    if (anyWaiting) {
        return (
            <p className="mt-4 text-sm text-muted-foreground">
                {query ? 'Nothing coming up matches that search.' : 'Nothing else is coming up.'}
            </p>
        );
    }
    return (
        <EmptyState
            className="mt-4"
            icon={<IconCalendarEvent size={24} stroke={1.75} />}
            title={`No ${tab === 'active' ? 'upcoming' : tab} appointments`}
            description={query ? 'No appointment matches that search.' : EMPTY_LINE[tab]}
            action={
                tab === 'active' && !query ? (
                    <Button asChild size="sm" className="gap-2">
                        {BOOK('Book a service')}
                    </Button>
                ) : null
            }
        />
    );
}

export default function ClientAppointments({ user, profileContext }: PortalPageProps): ReactElement {
    const lists: Record<Tab, AppointmentLite[]> = {
        active: usePageProps<AppointmentLite[]>('active', []),
        completed: usePageProps<AppointmentLite[]>('completed', []),
        cancelled: usePageProps<AppointmentLite[]>('cancelled', []),
    };
    const pastDue = usePageProps<AppointmentLite[]>('past-due', []);
    const stats = usePageProps<Stats>('stats', NO_STATS);
    const [query, setQuery] = useState('');
    const [tab, setTab] = useState<Tab>('active');

    const currentList = lists[tab];
    const q = query.trim().toLowerCase();
    const filtered = useMemo(() => currentList.filter((a) => matchesSearch(a, q)), [currentList, q]);
    // The visits waiting on the pro answer to the search too, instead of vanishing while it is open.
    const waiting = useMemo(
        () => (tab === 'active' ? pastDue.filter((a) => matchesSearch(a, q)) : []),
        [pastDue, q, tab],
    );

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-appointments"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="SERVICES"
            title="Appointments"
            subtitle="Track every service you've booked with local pros."
            actions={
                <Button asChild size="sm">
                    {BOOK('Book new')}
                </Button>
            }
        >
            {stats.unreviewed > 0 ? (
                <ReviewNudge
                    unreviewed={stats.unreviewed}
                    onReview={() => {
                        setTab('completed');
                    }}
                />
            ) : null}
            {waiting.length > 0 ? <WaitingForPro waiting={waiting} /> : null}
            <TabBar tab={tab} onTab={setTab} query={query} onQuery={setQuery} stats={stats} />
            <AppointmentList tab={tab} query={q} filtered={filtered} anyWaiting={waiting.length > 0} />
        </PageShell>
    );
}
