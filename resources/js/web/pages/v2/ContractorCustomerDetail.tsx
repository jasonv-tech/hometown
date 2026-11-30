import type { ReactElement } from 'react';
import { useState } from 'react';
import { motion } from 'framer-motion';
import { fadeIn } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import EmptyState from '@/components/ui/EmptyState';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { IconUser } from '@/components/icons';
import { usePageProps } from '@/hooks/usePageProps';
import { customerName } from '@/lib/formatters';
import type { PortalPageProps } from '@/types/user';
import type { CrmCustomer, CrmDeal, CrmQuote } from '@/types/crm';
import { CustomerSummary } from '@/web/components/customer-detail/CustomerSummary';
import { NotesTab } from '@/web/components/customer-detail/NotesTab';
import { DealsTab, JobsTab, OverviewTab, QuotesTab } from '@/web/components/customer-detail/Tabs';
import type { Job, Note, TimelineEntry } from '@/web/components/customer-detail/types';

type Tab = 'overview' | 'jobs' | 'quotes' | 'deals' | 'notes';

const NO_ENTRIES: TimelineEntry[] = [];
const NO_DEALS: CrmDeal[] = [];
const NO_QUOTES: CrmQuote[] = [];
const NO_JOBS: Job[] = [];
const NO_NOTES: Note[] = [];

interface Sections {
    customer: CrmCustomer;
    timeline: TimelineEntry[];
    deals: CrmDeal[];
    quotes: CrmQuote[];
    jobs: Job[];
}

/** The portal's tabs: on a phone they show when there are more to the side. Deals only when there are any. */
function CustomerTabs({ customer, timeline, deals, quotes, jobs }: Sections): ReactElement {
    const [notes, setNotes] = useState(usePageProps<Note[]>('notes', NO_NOTES));
    const [activeTab, setActiveTab] = useState<Tab>('overview');
    const tabs: { key: Tab; label: string; count?: number }[] = [
        { key: 'overview', label: 'Overview' },
        { key: 'jobs', label: 'Jobs', count: jobs.length },
        { key: 'quotes', label: 'Quotes', count: quotes.length },
        ...(deals.length > 0 ? [{ key: 'deals' as Tab, label: 'Deals', count: deals.length }] : []),
        { key: 'notes', label: 'Notes', count: notes.length },
    ];
    const panels: Record<Tab, () => ReactElement> = {
        overview: () => <OverviewTab customer={customer} timeline={timeline} quotes={quotes} jobs={jobs} />,
        jobs: () => <JobsTab jobs={jobs} />,
        quotes: () => <QuotesTab quotes={quotes} />,
        deals: () => <DealsTab deals={deals} />,
        notes: () => (
            <NotesTab
                customerId={customer.id}
                notes={notes}
                onAdded={(note) => {
                    setNotes((current) => [note, ...current]);
                }}
            />
        ),
    };
    return (
        <Tabs
            value={activeTab}
            onValueChange={(value) => {
                setActiveTab(value as Tab);
            }}
        >
            <TabsList aria-label="Customer sections" className="mb-4">
                {tabs.map((tab) => (
                    <TabsTrigger key={tab.key} value={tab.key}>
                        {tab.label}
                        {tab.count ? (
                            <span className="ml-1.5 text-muted-foreground tabular-nums">{tab.count}</span>
                        ) : null}
                    </TabsTrigger>
                ))}
            </TabsList>
            <TabsContent value={activeTab}>{panels[activeTab]()}</TabsContent>
        </Tabs>
    );
}

function ContractorCustomerDetail({ user, profileContext }: PortalPageProps): ReactElement {
    const customer = usePageProps<CrmCustomer | null>('customer', null);
    const timeline = usePageProps<TimelineEntry[]>('timeline', NO_ENTRIES);
    const deals = usePageProps<CrmDeal[]>('deals', NO_DEALS);
    const quotes = usePageProps<CrmQuote[]>('quotes', NO_QUOTES);
    const jobs = usePageProps<Job[]>('appointments', NO_JOBS);

    if (!customer) {
        return (
            <PageShell user={user} profileContext={profileContext} currentPage="contractor-customers" title="Customer">
                <EmptyState
                    icon={<IconUser size={24} />}
                    title="Customer not found"
                    description="We couldn’t load this customer."
                />
            </PageShell>
        );
    }

    const name = customerName(customer) ?? 'Unnamed customer';
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-customers"
            eyebrow="CUSTOMERS"
            title={name}
            subtitle={customer.lifecycle_stage_label}
            breadcrumbs={[{ label: 'Customers', href: '/portal/contractor/customers' }, { label: name }]}
        >
            <motion.div
                variants={fadeIn}
                initial="hidden"
                animate="visible"
                className="flex flex-col gap-4 lg:flex-row lg:items-start"
            >
                <div className="w-full shrink-0 lg:w-80">
                    <CustomerSummary customer={customer} name={name} />
                </div>
                <div className="min-w-0 flex-1">
                    <CustomerTabs customer={customer} timeline={timeline} deals={deals} quotes={quotes} jobs={jobs} />
                </div>
            </motion.div>
        </PageShell>
    );
}

export default ContractorCustomerDetail;
