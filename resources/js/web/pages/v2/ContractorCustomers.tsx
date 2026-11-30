import { useCallback, useState, type ReactElement } from 'react';
import { Plus } from 'lucide-react';
import { motion } from 'framer-motion';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import { fadeIn } from '@/lib/motion';
import type { PortalPageProps } from '@/types/user';
import type { CrmCustomer, PaginatedResponse } from '@/types/crm';
import { CustomerForm } from '@/web/components/customers/CustomerForm';
import { CustomerList, NoMatch, NoOneYet } from '@/web/components/customers/CustomerList';
import { CustomerStats, type BookStats } from '@/web/components/customers/CustomerStats';
import type { CustomerWithAnAccount, Filters } from '@/web/components/customers/customersData';
import { CustomerSearch, StageTabs } from '@/web/components/customers/StageTabs';
import { WithAnAccount } from '@/web/components/customers/WithAnAccount';

const EMPTY_PAGE: PaginatedResponse<CrmCustomer> = {
    data: [],
    current_page: 1,
    last_page: 1,
    per_page: 25,
    total: 0,
    from: null,
    to: null,
};

interface BookProps {
    page: PaginatedResponse<CrmCustomer>;
    filters: Filters;
    activeStage: string;
    searching: boolean;
    showWithAccount: boolean;
    onAdd: () => void;
}

/** The book itself, or what the empty page should say. */
function Book({ page, filters, activeStage, searching, showWithAccount, onAdd }: BookProps): ReactElement | null {
    if (page.data.length > 0) return <CustomerList page={page} />;
    if (!searching) return <NoOneYet withAccount={showWithAccount} onAdd={onAdd} />;
    // The customers with an account above are the answer to the search.
    return showWithAccount ? null : <NoMatch search={filters.search} activeStage={activeStage} />;
}

/**
 * Nobody at all yet: one way to add the first, and no filters over an empty page. With nobody and no work at all,
 * the tiles would be four zeros over the empty page.
 */
function emptiness(stats: BookStats | null, total: number, searching: boolean) {
    const noOneYet = !searching && (stats?.total ?? total) === 0;
    return { noOneYet, nothingToCount: noOneYet && !stats?.work_not_on_file?.jobs && !stats?.unpriced_jobs };
}

function useBook() {
    const page = usePageProps<PaginatedResponse<CrmCustomer>>('customers', EMPTY_PAGE);
    const filters = usePageProps<Filters>('filters', {});
    const stats = usePageProps<BookStats | null>('stats', null);
    // The people with an account and no record in the book, on the first page of the book.
    const withAccount = usePageProps<CustomerWithAnAccount[]>('with-an-account', []);
    const activeStage = filters.lifecycle_stage ?? '';
    const searching = Boolean(filters.search || activeStage);
    return { page, filters, stats, withAccount, activeStage, searching, ...emptiness(stats, page.total, searching) };
}

export default function ContractorCustomers({ user, profileContext }: PortalPageProps): ReactElement {
    const b = useBook();
    const [showForm, setShowForm] = useState(() => new URLSearchParams(window.location.search).get('new') === '1');
    const close = useCallback(() => {
        setShowForm(false);
    }, []);
    const open = (): void => {
        setShowForm(true);
    };
    const showWithAccount = b.withAccount.length > 0 && b.page.current_page === 1;

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            title="Customers"
            subtitle="Everyone you have worked for or quoted, and how things stand with each."
            currentPage="contractor-customers"
            actions={
                b.noOneYet ? undefined : (
                    <Button className="gap-1.5" onClick={open}>
                        <Plus className="h-4 w-4" />
                        Add customer
                    </Button>
                )
            }
        >
            <div className="flex flex-col gap-3">
                {b.nothingToCount ? null : <CustomerStats stats={b.stats} total={b.page.total} />}
                {showForm ? (
                    <motion.div variants={fadeIn} initial="hidden" animate="visible">
                        <CustomerForm onClose={close} />
                    </motion.div>
                ) : null}
                {b.noOneYet ? null : (
                    <>
                        <StageTabs activeStage={b.activeStage} />
                        <CustomerSearch activeStage={b.activeStage} search={b.filters.search} />
                    </>
                )}
                {/* Under the search, which looks at them too, and above the book: on most pros' pages they are who the
                    work was for. A stage filter leaves them out, since they have no stage. */}
                {showWithAccount ? <WithAnAccount people={b.withAccount} /> : null}
                <Book
                    page={b.page}
                    filters={b.filters}
                    activeStage={b.activeStage}
                    searching={b.searching}
                    showWithAccount={showWithAccount}
                    onAdd={open}
                />
            </div>
        </PageShell>
    );
}
