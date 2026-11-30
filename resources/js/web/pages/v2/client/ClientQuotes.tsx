import { useMemo, useState, type ReactElement } from 'react';
import { FileText, Search, ArrowRight, Clock, CheckCircle, DollarSign } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { usePageProps } from '@/hooks/usePageProps';
import { formatDate, formatDollars } from '@/lib/formatters';
import type { PortalPageProps } from '@/types/user';
import EmptyState from '@/components/ui/EmptyState';
import { TabsAndSearch } from '@/web/components/shared/TabsAndSearch';

interface QuoteDTO {
    id: number;
    number: string;
    status: 'draft' | 'sent' | 'viewed' | 'approved' | 'declined' | 'expired' | 'converted';
    status_label: string;
    status_color: string;
    currency: string;
    subtotal_cents: number;
    discount_cents: number;
    tax_cents: number;
    total_cents: number;
    deposit_cents: number;
    valid_until: string | null;
    terms: string | null;
    sent_at: string | null;
    approved_at: string | null;
    declined_at: string | null;
    created_at: string;
    company: {
        id: number;
        name: string;
        logo_url: string | null;
        brand_color: string | null;
    } | null;
    items?: { id: number; description: string; quantity: number; unit_price_cents: number; line_total_cents: number }[];
}

interface Summary {
    total_count: number;
    pending_count: number;
    approved_count: number;
    total_value: number;
}

function centsToUsd(cents: number): number {
    return cents / 100;
}

const TABS = [
    ['all', 'All'],
    ['pending', 'Pending'],
    ['approved', 'Approved'],
    ['declined', 'Declined'],
] as const;

type Tab = (typeof TABS)[number][0];

const NO_SUMMARY: Summary = { total_count: 0, pending_count: 0, approved_count: 0, total_value: 0 };

const IN_TAB: Record<Tab, (status: QuoteDTO['status']) => boolean> = {
    all: () => true,
    pending: (status) => status === 'sent' || status === 'viewed',
    approved: (status) => status === 'approved',
    declined: (status) => status === 'declined',
};

/** Four zeros say nothing a first-time customer needs; the numbers appear with the first quote. */
function QuoteStats({ summary }: { summary: Summary }): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            initial="hidden"
            animate="visible"
            className="grid grid-cols-2 gap-4 md:grid-cols-4"
        >
            <KpiStatCard icon={FileText} label="All quotes" value={summary.total_count} accentColor="indigo" />
            <KpiStatCard icon={Clock} label="Waiting on you" value={summary.pending_count} accentColor="amber" />
            <KpiStatCard icon={CheckCircle} label="Approved" value={summary.approved_count} accentColor="emerald" />
            <KpiStatCard
                icon={DollarSign}
                label="Total value"
                value={formatDollars(summary.total_value)}
                accentColor="sky"
            />
        </motion.div>
    );
}

function QuoteRow({ quote }: { quote: QuoteDTO }): ReactElement {
    return (
        <motion.a
            variants={listItem}
            href={`/portal/client/quotes/${String(quote.id)}`}
            className="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/50 sm:gap-4 sm:px-6 sm:py-4"
        >
            <CompanyBadge name={quote.company?.name ?? 'Contractor'} logoUrl={quote.company?.logo_url} size="sm" />
            <div className="min-w-0 flex-1 space-y-0.5">
                <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-sm font-medium text-foreground">
                        {quote.company?.name ?? 'Contractor'}
                    </p>
                    <p className="shrink-0 text-sm font-semibold text-foreground tabular-nums">
                        {formatDollars(centsToUsd(quote.total_cents))}
                    </p>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-xs text-muted-foreground">
                        {quote.number}
                        <span className="hidden md:inline">
                            {quote.sent_at ? ` · sent ${formatDate(quote.sent_at)}` : ''}
                            {quote.valid_until ? ` · valid until ${formatDate(quote.valid_until)}` : ''}
                        </span>
                    </p>
                    <StatusBadge status={quote.status} label={quote.status_label} size="sm" className="shrink-0" />
                </div>
            </div>
            {['sent', 'viewed'].includes(quote.status) ? (
                <Badge className="hidden shrink-0 bg-primary text-primary-foreground sm:inline-flex">
                    Action needed
                </Badge>
            ) : null}
            <ArrowRight className="hidden h-4 w-4 shrink-0 text-muted-foreground sm:block" />
        </motion.a>
    );
}

function QuoteList({ quotes, filtered }: { quotes: QuoteDTO[]; filtered: QuoteDTO[] }): ReactElement {
    if (quotes.length === 0) {
        return (
            <EmptyState
                className="mt-4"
                icon={<FileText className="h-6 w-6" />}
                title="No quotes yet"
                description="When a pro sends you a quote, it shows up here."
            />
        );
    }
    if (filtered.length === 0) {
        return (
            <EmptyState
                className="mt-4"
                icon={<Search className="h-6 w-6" />}
                title="No quotes match"
                description="Try another search or tab."
            />
        );
    }
    return (
        <Card className="mt-4 overflow-hidden">
            <CardContent className="divide-y divide-border p-0">
                <motion.div variants={listStagger} initial="hidden" animate="visible">
                    {filtered.map((quote) => (
                        <QuoteRow key={quote.id} quote={quote} />
                    ))}
                </motion.div>
            </CardContent>
        </Card>
    );
}

export default function ClientQuotes({ user, profileContext }: PortalPageProps): ReactElement {
    const quotes = usePageProps<QuoteDTO[]>('quotes', []);
    const summary = usePageProps<Summary>('summary', NO_SUMMARY);
    const [query, setQuery] = useState('');
    const [tab, setTab] = useState<Tab>('all');

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        return quotes.filter(
            (quote) =>
                IN_TAB[tab](quote.status) &&
                (!q || [quote.number, quote.company?.name].some((s) => (s ?? '').toLowerCase().includes(q))),
        );
    }, [quotes, query, tab]);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-quotes"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="SERVICES"
            title="Quotes"
            subtitle="Quotes you've received from pros."
        >
            {summary.total_count > 0 ? <QuoteStats summary={summary} /> : null}
            <TabsAndSearch
                tabs={TABS}
                placeholder="Search quotes…"
                tab={tab}
                onTab={setTab}
                query={query}
                onQuery={setQuery}
            />
            <QuoteList quotes={quotes} filtered={filtered} />
        </PageShell>
    );
}
