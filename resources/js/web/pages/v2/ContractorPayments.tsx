import type { ReactElement } from 'react';
import { useState } from 'react';
import { motion } from 'framer-motion';
import { DollarSign, CreditCard, CalendarDays } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { DataTable } from '@/components/ui/DataTable';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { Button } from '@/components/ui/button';
import { usePageProps, usePageFlag } from '@/hooks/usePageProps';
import { formatDollars } from '@/lib/formatters';
import { fadeIn } from '@/lib/motion';
import type { PortalPageProps } from '@/types/user';
import { OnlinePaymentsSection } from '@/web/components/payments/OnlinePayments';
import {
    NO_INVOICES,
    columns,
    type OpenInvoice,
    type PaymentRow,
    type Stats,
    type StripeAccount,
} from '@/web/components/payments/paymentsData';
import { RecordPaymentDialog } from '@/web/components/payments/RecordPaymentDialog';

function PaymentStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            initial="hidden"
            animate="visible"
            className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3"
        >
            <KpiStatCard
                label="Collected, all time"
                value={formatDollars(stats.total_revenue_cents / 100)}
                icon={DollarSign}
                accentColor="emerald"
            />
            <KpiStatCard
                label="Collected this month"
                value={formatDollars(stats.this_month_cents / 100)}
                icon={CalendarDays}
                accentColor="indigo"
            />
            <div className="col-span-2 md:col-span-1">
                <KpiStatCard
                    label="Payments recorded"
                    value={String(stats.count)}
                    icon={CreditCard}
                    accentColor="amber"
                />
            </div>
        </motion.div>
    );
}

export default function ContractorPayments({ user, profileContext }: PortalPageProps): ReactElement {
    const stripeConnected = usePageFlag('stripe-connected');
    const stripeAccount = usePageProps<StripeAccount | null>('stripe-account', null);
    const payments = usePageProps<PaymentRow[]>('payments', []);
    const stats = usePageProps<Stats>('stats', { total_revenue_cents: 0, this_month_cents: 0, count: 0 });
    const openInvoices = usePageProps<OpenInvoice[]>('open-invoices', NO_INVOICES);
    const [recording, setRecording] = useState(false);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-payments"
            title="Payments"
            subtitle="What your customers paid you: card payments through Stripe, and the cash, checks and transfers you record."
            actions={
                <Button
                    onClick={() => {
                        setRecording(true);
                    }}
                >
                    <DollarSign className="h-4 w-4" />
                    Record a payment
                </Button>
            }
        >
            <PaymentStats stats={stats} />

            <section aria-labelledby="payments-title">
                <div className="mb-3">
                    <h2 id="payments-title" className="text-base font-semibold text-foreground">
                        Recent payments
                    </h2>
                    <p className="text-sm text-muted-foreground">The last 50, newest first.</p>
                </div>
                <DataTable
                    columns={columns}
                    data={payments}
                    searchableKey="customer_name"
                    searchPlaceholder="Search by customer…"
                    emptyTitle="No payments recorded yet"
                    emptyDescription="Card payments show up here on their own. Record cash, checks and transfers so your totals stay right."
                    emptyAction={
                        <Button
                            onClick={() => {
                                setRecording(true);
                            }}
                        >
                            Record a payment
                        </Button>
                    }
                    pageSize={10}
                />
            </section>

            {stripeConnected ? <OnlinePaymentsSection account={stripeAccount} /> : null}

            <RecordPaymentDialog open={recording} onOpenChange={setRecording} openInvoices={openInvoices} />
        </PageShell>
    );
}
