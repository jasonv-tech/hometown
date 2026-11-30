import { useMemo, useState, type ReactElement } from 'react';
import { Receipt, Search, Download, ArrowRight, DollarSign, CreditCard } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import EmptyState from '@/components/ui/EmptyState';
import { usePageProps } from '@/hooks/usePageProps';
import { formatDate, formatDollars } from '@/lib/formatters';
import type { PortalPageProps } from '@/types/user';
import { TabsAndSearch } from '@/web/components/shared/TabsAndSearch';

interface InvoiceDTO {
    id: number;
    number: string;
    /** draft, issued, paid or void. */
    status: string;
    currency: string;
    subtotal: number;
    tax: number;
    total: number;
    /** Left to pay on an issued invoice, after a deposit or a part paid; 0 once paid. */
    owed: number;
    notes: string | null;
    issued_at: string | null;
    due_at: string | null;
    paid_at: string | null;
    appointment_id: number | null;
    company: {
        id: number;
        name: string;
        logo_url: string | null;
        brand_color: string | null;
    } | null;
    items?: { id: number; description: string; quantity: number; unit_price: number; amount: number }[];
}

interface Summary {
    outstanding_total: number;
    paid_ytd: number;
    unpaid_count: number;
    paid_count: number;
}

const NO_SUMMARY: Summary = { outstanding_total: 0, paid_ytd: 0, unpaid_count: 0, paid_count: 0 };

const TABS = [
    ['all', 'All'],
    ['issued', 'Unpaid'],
    ['paid', 'Paid'],
] as const;

type Tab = (typeof TABS)[number][0];

function SummaryStats({ summary }: { summary: Summary }): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            initial="hidden"
            animate="visible"
            className="grid grid-cols-2 gap-4 md:grid-cols-4"
        >
            <KpiStatCard
                icon={DollarSign}
                label="You owe"
                value={formatDollars(summary.outstanding_total)}
                accentColor="amber"
            />
            <KpiStatCard
                icon={CreditCard}
                label="Paid this year"
                value={formatDollars(summary.paid_ytd)}
                accentColor="emerald"
            />
            <KpiStatCard
                icon={Receipt}
                label="Unpaid"
                value={summary.unpaid_count}
                accentColor={summary.unpaid_count > 0 ? 'rose' : 'emerald'}
            />
            <KpiStatCard icon={Receipt} label="Paid" value={summary.paid_count} accentColor="sky" />
        </motion.div>
    );
}

/** Issued, due or paid, whichever of them the invoice has. */
function datesOf(inv: InvoiceDTO): string {
    let dates = inv.issued_at ? ` · issued ${formatDate(inv.issued_at)}` : '';
    if (inv.due_at && inv.status === 'issued') dates += ` · due ${formatDate(inv.due_at)}`;
    if (inv.paid_at && inv.status === 'paid') dates += ` · paid ${formatDate(inv.paid_at)}`;
    return dates;
}

function Amount({ inv }: { inv: InvoiceDTO }): ReactElement {
    if (inv.status === 'issued' && inv.owed < inv.total) {
        return (
            <>
                <span className="font-semibold">{formatDollars(inv.owed)}</span>
                <span className="text-muted-foreground"> of {formatDollars(inv.total)}</span>
            </>
        );
    }
    return <span className="font-semibold">{formatDollars(inv.total)}</span>;
}

/** The whole row opens the invoice; the PDF button sits above that link, so neither link holds the other. */
function InvoiceRow({ inv }: { inv: InvoiceDTO }): ReactElement {
    const pro = inv.company?.name ?? 'Your pro';
    return (
        <motion.div
            variants={listItem}
            className="relative flex items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/50 sm:gap-4 sm:px-6 sm:py-4"
        >
            <CompanyBadge name={pro} logoUrl={inv.company?.logo_url} size="sm" />
            <div className="min-w-0 flex-1 space-y-0.5">
                <div className="flex items-center justify-between gap-2">
                    <a
                        href={`/portal/client/invoices/${String(inv.id)}`}
                        className="truncate text-sm font-medium text-foreground after:absolute after:inset-0"
                    >
                        {pro}
                    </a>
                    <p className="shrink-0 text-sm text-foreground tabular-nums">
                        <Amount inv={inv} />
                    </p>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-xs text-muted-foreground">
                        {inv.number}
                        <span className="hidden md:inline">{datesOf(inv)}</span>
                    </p>
                    <StatusBadge status={inv.status} size="sm" className="shrink-0" />
                </div>
            </div>
            <Button asChild variant="outline" size="icon" className="relative z-10 ml-2 hidden shrink-0 sm:inline-flex">
                <a
                    href={`/portal/client/invoices/${String(inv.id)}/pdf`}
                    target="_blank"
                    rel="noopener"
                    aria-label="Download PDF"
                >
                    <Download className="h-4 w-4" />
                </a>
            </Button>
            <ArrowRight className="hidden h-4 w-4 shrink-0 text-muted-foreground sm:block" />
        </motion.div>
    );
}

function InvoiceList({ invoices, filtered }: { invoices: InvoiceDTO[]; filtered: InvoiceDTO[] }): ReactElement {
    if (invoices.length === 0) {
        return (
            <EmptyState
                className="mt-4"
                icon={<Receipt className="h-6 w-6" />}
                title="No invoices yet"
                description="When a pro bills you, the invoice shows up here and in your email."
            />
        );
    }
    if (filtered.length === 0) {
        return (
            <EmptyState
                className="mt-4"
                icon={<Search className="h-6 w-6" />}
                title="No invoices match"
                description="Try another search or tab."
            />
        );
    }
    return (
        <Card className="mt-4 overflow-hidden">
            <CardContent className="divide-y divide-border p-0">
                <motion.div variants={listStagger} initial="hidden" animate="visible">
                    {filtered.map((inv) => (
                        <InvoiceRow key={inv.id} inv={inv} />
                    ))}
                </motion.div>
            </CardContent>
        </Card>
    );
}

export default function ClientInvoices({ user, profileContext }: PortalPageProps): ReactElement {
    const invoices = usePageProps<InvoiceDTO[]>('invoices', []);
    const summary = usePageProps<Summary>('summary', NO_SUMMARY);
    const [query, setQuery] = useState('');
    const [tab, setTab] = useState<Tab>('all');

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        return invoices.filter((inv) => {
            if (tab !== 'all' && inv.status !== tab) return false;
            if (!q) return true;
            return [inv.number, inv.company?.name].some((s) => (s ?? '').toLowerCase().includes(q));
        });
    }, [invoices, query, tab]);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-invoices"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="BILLING"
            title="Invoices"
            subtitle="Every invoice billed to you by the pros you've hired."
        >
            {summary.unpaid_count + summary.paid_count > 0 ? <SummaryStats summary={summary} /> : null}
            <TabsAndSearch
                tabs={TABS}
                placeholder="Search invoices…"
                tab={tab}
                onTab={setTab}
                query={query}
                onQuery={setQuery}
            />
            <InvoiceList invoices={invoices} filtered={filtered} />
        </PageShell>
    );
}
