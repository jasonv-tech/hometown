import { useMemo, useState, type ReactElement } from 'react';
import { motion } from 'framer-motion';
import { CreditCard, DollarSign, FileText, Plus } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { NoCompanyState } from '@/components/shared/NoCompanyState';
import { Button } from '@/components/ui/button';
import { usePageFlag, usePageProps } from '@/hooks/usePageProps';
import { formatDollars } from '@/lib/formatters';
import { fadeIn } from '@/lib/motion';
import type { PortalPageProps } from '@/types/user';
import { InvoiceList } from '@/web/components/invoices/InvoiceList';
import type { ClientLite, Invoice, Summary } from '@/web/components/invoices/invoiceTypes';
import { NewInvoiceDrawer } from '@/web/components/invoices/NewInvoiceDrawer';
import { useNewInvoice } from '@/web/components/invoices/useNewInvoice';

const NO_SUMMARY: Summary = { total_draft: 0, total_issued: 0, total_paid: 0, outstanding: 0, collected_this_month: 0 };

function Totals({ summary }: { summary: Summary }): ReactElement {
    return (
        <motion.div
            className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4"
            variants={fadeIn}
            initial="hidden"
            animate="visible"
        >
            <KpiStatCard
                label="Outstanding"
                value={formatDollars(summary.outstanding)}
                icon={DollarSign}
                accentColor="amber"
            />
            <KpiStatCard
                label="Paid this month"
                value={formatDollars(summary.collected_this_month)}
                icon={CreditCard}
                accentColor="emerald"
            />
            <KpiStatCard label="Issued" value={summary.total_issued} icon={FileText} accentColor="blue" />
            <KpiStatCard label="Paid invoices" value={summary.total_paid} icon={DollarSign} accentColor="indigo" />
        </motion.div>
    );
}

export default function ContractorInvoicesV2({ user, profileContext }: PortalPageProps): ReactElement {
    const noCompany = usePageFlag('no-company');
    const invoices = usePageProps<Invoice[]>('invoices', []);
    const summary = usePageProps<Summary>('summary', NO_SUMMARY);
    const clients = usePageProps<ClientLite[]>('clients', []);
    const [status, setStatus] = useState('all');
    const form = useNewInvoice(noCompany);
    const shown = useMemo(
        () => (status === 'all' ? invoices : invoices.filter((i) => i.status === status)),
        [invoices, status],
    );

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-invoices"
            eyebrow="BILLING"
            title="Invoices"
            subtitle="Invoices you've sent and what's been paid."
            actions={
                <Button
                    onClick={() => {
                        form.setOpen(true);
                    }}
                >
                    <Plus className="h-4 w-4" />
                    New invoice
                </Button>
            }
        >
            {noCompany ? (
                <NoCompanyState />
            ) : (
                <>
                    <Totals summary={summary} />
                    <InvoiceList invoices={invoices} shown={shown} status={status} setStatus={setStatus} />
                    <NewInvoiceDrawer form={form} clients={clients} />
                </>
            )}
        </PageShell>
    );
}
