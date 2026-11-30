import type { ReactElement } from 'react';
import { Plus, Search, Users } from 'lucide-react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DataTable } from '@/components/ui/DataTable';
import EmptyState from '@/components/ui/EmptyState';
import { StatusBadge, lifecycleBadgeKey } from '@/components/ui/StatusBadge';
import { customerName } from '@/lib/formatters';
import { fadeIn } from '@/lib/motion';
import type { CrmCustomer, PaginatedResponse } from '@/types/crm';
import { LIFECYCLE_PILLS, WorkDone, columns, contactLine, hasName } from './customersData';

const pageHref = (n: number): string => {
    const params = new URLSearchParams(window.location.search);
    params.set('page', String(n));
    return `/portal/contractor/customers?${params.toString()}`;
};

/** A column nobody on this page has a value for is left out, not shown as a row of dashes. */
function columnsFor(customers: CrmCustomer[]): typeof columns {
    return columns.filter((col) => {
        const key = (col as { accessorKey?: string }).accessorKey;
        if (key === 'health_score') return customers.some((c) => c.health_score != null);
        if (key === 'last_contact_at') return customers.some((c) => Boolean(c.last_contact_at));
        // A number that is someone's only name is already the name: a column of dashes says nothing.
        if (key === 'phone_e164') return customers.some((c) => hasName(c) && Boolean(c.phone_e164));
        return true;
    });
}

function PhoneList({ customers }: { customers: CrmCustomer[] }): ReactElement {
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible" className="md:hidden">
            <Card className="overflow-hidden">
                <CardContent className="divide-y divide-border p-0">
                    {customers.map((c) => (
                        <a
                            key={c.id}
                            href={`/portal/contractor/customers/${String(c.id)}`}
                            className="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/50"
                        >
                            <div className="min-w-0 flex-1 space-y-0.5">
                                <div className="flex items-center justify-between gap-2">
                                    <p className="truncate text-sm font-medium text-foreground">
                                        {customerName(c) ?? 'Unnamed customer'}
                                    </p>
                                    <div className="shrink-0 text-right">
                                        <WorkDone
                                            cents={c.work_done_cents ?? 0}
                                            unpriced={c.unpriced}
                                            className="font-semibold"
                                        />
                                    </div>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <p className="truncate text-xs text-muted-foreground">{contactLine(c)}</p>
                                    <StatusBadge
                                        status={lifecycleBadgeKey(c.lifecycle_stage)}
                                        label={c.lifecycle_stage_label}
                                        size="sm"
                                        className="shrink-0"
                                    />
                                </div>
                            </div>
                        </a>
                    ))}
                </CardContent>
            </Card>
        </motion.div>
    );
}

/** A page that does not exist is a disabled button, not a link that looks live. */
function Pager({ page }: { page: PaginatedResponse<CrmCustomer> }): ReactElement {
    return (
        <nav aria-label="Pages" className="flex items-center justify-between text-sm text-muted-foreground">
            <span className="tabular-nums">
                {page.from}–{page.to} of {page.total.toLocaleString()}
            </span>
            {/* A page that does not exist is a disabled button, not a link that looks live. */}
            <div className="flex items-center gap-2">
                {page.current_page > 1 ? (
                    <Button variant="outline" className="h-9" asChild>
                        <a href={pageHref(page.current_page - 1)}>Previous</a>
                    </Button>
                ) : (
                    <Button variant="outline" className="h-9" disabled>
                        Previous
                    </Button>
                )}
                {page.current_page < page.last_page ? (
                    <Button variant="outline" className="h-9" asChild>
                        <a href={pageHref(page.current_page + 1)}>Next</a>
                    </Button>
                ) : (
                    <Button variant="outline" className="h-9" disabled>
                        Next
                    </Button>
                )}
            </div>
        </nav>
    );
}

/** A search that finds no one, or only a stage chosen with nobody in it: each says which. */
export function NoMatch({ search, activeStage }: { search: string | undefined; activeStage: string }): ReactElement {
    if (search) {
        return (
            <EmptyState
                title="No customers match"
                description="Try another name, email or phone number."
                icon={<Search className="h-12 w-12" />}
                action={
                    <Button size="sm" variant="outline" asChild>
                        <a href="/portal/contractor/customers">Clear the search</a>
                    </Button>
                }
            />
        );
    }
    return (
        <EmptyState
            title={`No customers in “${LIFECYCLE_PILLS.find((pill) => pill.value === activeStage)?.label ?? activeStage}”`}
            // Booking and finishing jobs move people through the first three; Gone quiet and Lost are the pro's call.
            description={
                ['dormant', 'churned'].includes(activeStage)
                    ? 'No customers here yet.'
                    : 'Customers move from one stage to the next as you book and finish their jobs.'
            }
            icon={<Users className="h-12 w-12" />}
            action={
                <Button size="sm" variant="outline" asChild>
                    <a href="/portal/contractor/customers">Show all customers</a>
                </Button>
            }
        />
    );
}

/** Nobody in the book: the first one to add, unless the customers with an account above stand for it. */
export function NoOneYet({ withAccount, onAdd }: { withAccount: boolean; onAdd: () => void }): ReactElement {
    return (
        <EmptyState
            title={withAccount ? 'No other customers yet' : 'No customers yet'}
            description="People who text your line and customers you add show up here, with where each one stands."
            icon={<Users className="h-12 w-12" />}
            // With customers above, the header's Add customer is the one way to add another.
            action={
                withAccount ? undefined : (
                    <Button size="sm" className="gap-1.5" onClick={onAdd}>
                        <Plus className="h-4 w-4" />
                        Add your first customer
                    </Button>
                )
            }
        />
    );
}

export function CustomerList({ page }: { page: PaginatedResponse<CrmCustomer> }): ReactElement {
    const customers = page.data;
    return (
        <>
            <PhoneList customers={customers} />
            <motion.div variants={fadeIn} initial="hidden" animate="visible" className="hidden md:block">
                <DataTable
                    columns={columnsFor(customers)}
                    data={customers}
                    searchable={false}
                    pageSize={page.per_page}
                    onRowClick={(row) => {
                        window.location.href = `/portal/contractor/customers/${String(row.id)}`;
                    }}
                    emptyTitle="No matching customers"
                    emptyDescription="Try adjusting your search or filters."
                />
            </motion.div>
            {page.last_page > 1 ? <Pager page={page} /> : null}
        </>
    );
}
