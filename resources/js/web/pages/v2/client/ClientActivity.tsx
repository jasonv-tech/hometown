import { useMemo, useRef, useState, type ReactElement } from 'react';
import { motion } from 'framer-motion';
import { fadeIn } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import EmptyState from '@/components/ui/EmptyState';
import { IconActivity, IconCreditCard, IconFileText } from '@/components/icons';
import { usePageProps } from '@/hooks/usePageProps';
import { cn } from '@/lib/utils';
import { readJson } from '@/lib/json';
import type { User, ProfileContext } from '@/types/user';

interface Props {
    user: User | null;
    profileContext: ProfileContext | null;
}

interface Entry {
    id: number;
    kind: string;
    summary: string;
    occurred_at: string | null;
}

interface Pagination {
    current_page: number;
    last_page: number;
    total: number;
}

type Filter = 'all' | 'quote' | 'payment';

const NO_ENTRIES: Entry[] = [];
const FIRST_PAGE: Pagination = { current_page: 1, last_page: 1, total: 0 };

const EMPTY: Record<Filter, { title: string; description: string }> = {
    all: {
        title: 'No activity yet',
        description: 'When a pro sends you a quote or you pay for a job, it shows up here.',
    },
    quote: { title: 'No quotes yet', description: 'Quotes from your pros show up here, along with what you decided.' },
    payment: {
        title: 'No payments yet',
        description: 'Your payments and any refunds show up here once they go through.',
    },
};

function filterFromUrl(): Filter {
    const kind = new URLSearchParams(window.location.search).get('kind');
    return kind === 'quote' || kind === 'payment' ? kind : 'all';
}

function dayKey(date: Date): string {
    return `${String(date.getFullYear())}-${String(date.getMonth())}-${String(date.getDate())}`;
}

function dayLabel(date: Date): string {
    const today = new Date();
    const yesterday = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 1);
    if (dayKey(date) === dayKey(today)) return 'Today';
    if (dayKey(date) === dayKey(yesterday)) return 'Yesterday';
    return date.toLocaleDateString('en-US', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        ...(date.getFullYear() === today.getFullYear() ? {} : { year: 'numeric' }),
    });
}

function groupByDay(entries: Entry[]): { key: string; label: string; entries: Entry[] }[] {
    const groups = new Map<string, { key: string; label: string; entries: Entry[] }>();
    for (const entry of entries) {
        if (!entry.occurred_at) continue;
        const date = new Date(entry.occurred_at);
        const key = dayKey(date);
        const group = groups.get(key) ?? { key, label: dayLabel(date), entries: [] };
        groups.set(key, { ...group, entries: [...group.entries, entry] });
    }
    return Array.from(groups.values());
}

/** The activity on screen, one filter and page at a time, and the request that fills it. */
function useActivity() {
    const [entries, setEntries] = useState(usePageProps<Entry[]>('activities', NO_ENTRIES));
    const [pagination, setPagination] = useState(usePageProps<Pagination>('pagination', FIRST_PAGE));
    const [filter, setFilter] = useState<Filter>(filterFromUrl);
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    // Only the last request may fill the list: a quick second click must not be overwritten by the first.
    const latestRef = useRef(0);

    const load = async (next: Filter, page: number): Promise<void> => {
        const params = new URLSearchParams();
        if (next !== 'all') params.set('kind', next);
        if (page > 1) params.set('page', String(page));
        const query = params.toString();
        const url = `/portal/client/activity${query ? `?${query}` : ''}`;
        const request = ++latestRef.current;

        setFilter(next);
        setLoading(true);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error(String(response.status));
            const data = await readJson<{ activities: Entry[]; pagination: Pagination }>(response);
            if (request !== latestRef.current) return;
            setEntries(data.activities);
            setPagination(data.pagination);
            setFailed(false);
            window.history.replaceState(null, '', url);
        } catch {
            if (request === latestRef.current) setFailed(true);
        } finally {
            if (request === latestRef.current) setLoading(false);
        }
    };

    return {
        entries,
        pagination,
        filter,
        loading,
        failed,
        load: (next: Filter, page: number) => {
            void load(next, page);
        },
    };
}

function DayList({ days, loading }: { days: ReturnType<typeof groupByDay>; loading: boolean }): ReactElement {
    return (
        <div className={cn('space-y-6 transition-opacity', loading && 'opacity-60')}>
            {days.map((day) => (
                <section key={day.key} aria-labelledby={`day-${day.key}`}>
                    <h2 id={`day-${day.key}`} className="mb-2 text-sm font-medium text-muted-foreground">
                        {day.label}
                    </h2>
                    <Card className="overflow-hidden p-0 shadow-sm">
                        <ul className="divide-y divide-border">
                            {day.entries.map((entry) => {
                                const Icon = entry.kind.startsWith('payment.') ? IconCreditCard : IconFileText;
                                return (
                                    <li key={entry.id} className="flex items-start gap-3 px-4 py-3 sm:px-5">
                                        <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                            <Icon size={16} aria-hidden="true" />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <p className="text-sm text-foreground">{entry.summary}</p>
                                            <p className="mt-0.5 text-xs text-muted-foreground tabular-nums">
                                                {new Date(entry.occurred_at ?? '').toLocaleTimeString('en-US', {
                                                    hour: 'numeric',
                                                    minute: '2-digit',
                                                })}
                                            </p>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    </Card>
                </section>
            ))}
        </div>
    );
}

function Pager({
    pagination,
    loading,
    onPage,
}: {
    pagination: Pagination;
    loading: boolean;
    onPage: (page: number) => void;
}): ReactElement {
    return (
        <nav aria-label="Activity pages" className="mt-6 flex items-center justify-between gap-3">
            <Button
                variant="outline"
                className="h-10"
                disabled={loading || pagination.current_page <= 1}
                onClick={() => {
                    onPage(pagination.current_page - 1);
                }}
            >
                Newer
            </Button>
            <span className="text-sm text-muted-foreground tabular-nums">
                Page {pagination.current_page} of {pagination.last_page}
            </span>
            <Button
                variant="outline"
                className="h-10"
                disabled={loading || pagination.current_page >= pagination.last_page}
                onClick={() => {
                    onPage(pagination.current_page + 1);
                }}
            >
                Older
            </Button>
        </nav>
    );
}

export default function ClientActivity({ user, profileContext }: Props): ReactElement {
    const { entries, pagination, filter, loading, failed, load } = useActivity();
    const days = useMemo(() => groupByDay(entries), [entries]);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-activity"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="OVERVIEW"
            title="Activity"
            subtitle="Your quotes and payments with every pro, newest first."
        >
            <motion.div variants={fadeIn} initial="hidden" animate="visible">
                <Tabs
                    value={filter}
                    onValueChange={(value) => {
                        load(value as Filter, 1);
                    }}
                >
                    <TabsList>
                        <TabsTrigger value="all">All</TabsTrigger>
                        <TabsTrigger value="quote">Quotes</TabsTrigger>
                        <TabsTrigger value="payment">Payments</TabsTrigger>
                    </TabsList>

                    <TabsContent value={filter} className="mt-4" aria-busy={loading}>
                        {failed ? (
                            <Card className="flex flex-col items-start gap-3 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-sm text-foreground">We couldn't load your activity.</p>
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        load(filter, pagination.current_page);
                                    }}
                                    disabled={loading}
                                >
                                    Try again
                                </Button>
                            </Card>
                        ) : days.length === 0 ? (
                            <EmptyState
                                icon={<IconActivity size={24} />}
                                title={EMPTY[filter].title}
                                description={EMPTY[filter].description}
                                className={cn(loading && 'opacity-60')}
                            />
                        ) : (
                            <DayList days={days} loading={loading} />
                        )}
                    </TabsContent>
                </Tabs>

                {pagination.last_page > 1 && !failed ? (
                    <Pager
                        pagination={pagination}
                        loading={loading}
                        onPage={(n) => {
                            load(filter, n);
                        }}
                    />
                ) : null}
            </motion.div>
        </PageShell>
    );
}
