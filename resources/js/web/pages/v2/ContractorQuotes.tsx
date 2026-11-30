import type { ReactElement } from 'react';
import { useCallback, useMemo, useState } from 'react';
import { Plus, FileText, ClipboardList, Send, ThumbsUp, ThumbsDown } from 'lucide-react';
import { motion } from 'framer-motion';
import { PageShell } from '@/components/layouts/PageShell';
import { DataTable } from '@/components/ui/DataTable';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { useTabScroller } from '@/lib/tabScroller';
import { cn } from '@/lib/utils';
import type { CrmQuote, PaginatedResponse } from '@/types/crm';
import type { PortalPageProps } from '@/types/user';
import { NewQuoteForm, useQuoteDraft } from '@/web/components/quotes/NewQuoteForm';
import { STATUS_FILTERS, columns, type PrefillCustomer, type QuoteStats } from '@/web/components/quotes/quotesData';

const NO_QUOTES: PaginatedResponse<CrmQuote> = {
    data: [],
    current_page: 1,
    last_page: 1,
    per_page: 25,
    total: 0,
    from: null,
    to: null,
};

const NO_STATS: QuoteStats = { draft: 0, sent: 0, approved: 0, declined: 0, total: 0 };

function Stats({ stats }: { stats: QuoteStats }): ReactElement {
    return (
        <motion.div
            className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-5 max-md:[&>*:last-child:nth-child(odd)]:col-span-2"
            variants={fadeIn}
            initial="hidden"
            animate="visible"
        >
            <KpiStatCard label="Total" value={stats.total} icon={ClipboardList} accentColor="indigo" />
            <KpiStatCard label="Draft" value={stats.draft} icon={FileText} accentColor="amber" />
            <KpiStatCard label="Sent" value={stats.sent} icon={Send} accentColor="blue" />
            <KpiStatCard label="Approved" value={stats.approved} icon={ThumbsUp} accentColor="emerald" />
            <KpiStatCard label="Declined" value={stats.declined} icon={ThumbsDown} accentColor="rose" />
        </motion.div>
    );
}

/** Status views as tabs: one row that scrolls on a phone, as on the customer list, its edge faded like the tabs'. */
function StatusTabs({
    activeStatus,
    onChange,
}: {
    activeStatus: string;
    onChange: (status: string) => void;
}): ReactElement {
    const [chipsRef, chipsOverflow] = useTabScroller<HTMLDivElement>('[aria-pressed="true"]');
    return (
        <div
            ref={chipsRef}
            data-overflow={chipsOverflow || undefined}
            className="mb-4 flex items-center gap-1 overflow-x-auto border-b border-border [scrollbar-width:none] data-[overflow]:[mask-image:linear-gradient(to_right,black_85%,transparent)] sm:overflow-visible sm:[mask-image:none] [&::-webkit-scrollbar]:hidden"
        >
            {STATUS_FILTERS.map((f) => (
                <button
                    key={f.value}
                    type="button"
                    onClick={() => {
                        onChange(f.value);
                    }}
                    aria-pressed={activeStatus === f.value}
                    // The same chips as the customer list.
                    className={cn(
                        '-mb-px inline-flex shrink-0 items-center border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                        activeStatus === f.value
                            ? 'border-foreground text-foreground'
                            : 'border-transparent text-muted-foreground hover:text-foreground',
                    )}
                >
                    {f.label}
                </button>
            ))}
        </div>
    );
}

/** The status in the URL, so a reload or a shared link keeps the view. */
function useStatusFilter(): [string, (status: string) => void] {
    const [activeStatus, setActiveStatus] = useState(
        () => new URLSearchParams(window.location.search).get('status') ?? '',
    );
    const change = (status: string): void => {
        setActiveStatus(status);
        const url = new URL(window.location.href);
        if (status) url.searchParams.set('status', status);
        else url.searchParams.delete('status');
        window.history.replaceState({}, '', url.toString());
    };
    return [activeStatus, change];
}

export default function ContractorQuotes({ user, profileContext }: PortalPageProps): ReactElement {
    const paginated = usePageProps<PaginatedResponse<CrmQuote>>('quotes', NO_QUOTES);
    const stats = usePageProps<QuoteStats>('stats', NO_STATS);
    const prefill = usePageProps<PrefillCustomer | null>('prefill-customer', null);
    const [activeStatus, setActiveStatus] = useStatusFilter();
    const [showForm, setShowForm] = useState(() => new URLSearchParams(window.location.search).get('new') === '1');
    const closeForm = useCallback(() => {
        setShowForm(false);
    }, []);
    const draft = useQuoteDraft(prefill, closeForm);

    // Filtered client-side within the loaded page.
    const quotes = useMemo(
        () => (activeStatus ? paginated.data.filter((q) => q.status === activeStatus) : paginated.data),
        [paginated.data, activeStatus],
    );

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-quotes"
            eyebrow="SALES"
            title="Quotes"
            subtitle="Your quotes and where each one stands."
            breadcrumbs={[{ label: 'Dashboard', href: '/portal/contractor' }, { label: 'Quotes' }]}
            actions={
                <Button
                    onClick={() => {
                        setShowForm(true);
                    }}
                >
                    <Plus className="h-4 w-4" />
                    New quote
                </Button>
            }
        >
            {showForm ? <NewQuoteForm draft={draft} onClose={closeForm} /> : null}
            <Stats stats={stats} />
            <StatusTabs activeStatus={activeStatus} onChange={setActiveStatus} />
            <motion.div variants={listStagger} initial="hidden" animate="visible">
                <motion.div variants={listItem}>
                    <DataTable
                        columns={columns}
                        data={quotes}
                        onRowClick={(row) => {
                            window.location.href = `/portal/contractor/quotes/${String(row.id)}`;
                        }}
                        searchPlaceholder="Search quote number…"
                        emptyTitle="No quotes yet"
                        emptyDescription="Write one with New quote: who it’s for, the work and the price."
                    />
                </motion.div>
            </motion.div>
        </PageShell>
    );
}
