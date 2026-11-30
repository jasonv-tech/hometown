import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { PageShell } from '@/components/layouts/PageShell';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePageProps } from '@/hooks/usePageProps';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { customerName } from '@/lib/formatters';
import type { PortalPageProps } from '@/types/user';
import { InvoiceBanner, ItemsCard, LinkCard, SummaryCard } from '@/web/components/quote-detail/QuoteCards';
import { paymentOf, type PaymentSummary, type Quote } from '@/web/components/quote-detail/quoteDetail';
import { ActivityCard, CustomerCard, PaymentCard, TimelineCard } from '@/web/components/quote-detail/QuoteSideCards';

const PUBLIC_STATES = ['sent', 'viewed', 'approved', 'converted'];

function NotFound({ user, profileContext }: PortalPageProps): ReactElement {
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-quote-detail"
            eyebrow="SALES"
            title="Quote"
            breadcrumbs={[{ label: 'Quotes', href: '/portal/contractor/quotes' }, { label: 'Not found' }]}
        >
            <Card>
                <CardContent className="py-4 text-center text-sm text-muted-foreground">Quote not found.</CardContent>
            </Card>
        </PageShell>
    );
}

function MainColumn({ quote }: { quote: Quote }): ReactElement {
    // /q/{token} is the customer's page (QuoteHubController). This pointed at /quote/{token}, which is not a route, so
    // every copied link was a 404.
    const publicUrl = quote.approval_token ? `${window.location.origin}/q/${quote.approval_token}` : null;
    return (
        <motion.div
            variants={listStagger}
            initial="hidden"
            animate="visible"
            className="space-y-4 sm:space-y-3 lg:col-span-2"
        >
            <motion.div variants={listItem}>
                <SummaryCard quote={quote} />
            </motion.div>
            {publicUrl && PUBLIC_STATES.includes(quote.status) ? (
                <motion.div variants={listItem}>
                    <LinkCard publicUrl={publicUrl} />
                </motion.div>
            ) : null}
            <motion.div variants={listItem}>
                <ItemsCard quote={quote} />
            </motion.div>
            {quote.terms ? (
                <motion.div variants={listItem}>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base font-semibold">Terms</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm whitespace-pre-wrap text-muted-foreground">{quote.terms}</p>
                        </CardContent>
                    </Card>
                </motion.div>
            ) : null}
        </motion.div>
    );
}

function SideColumn({ quote, pay }: { quote: Quote; pay: PaymentSummary | null }): ReactElement {
    const activities = quote.activities ?? [];
    return (
        <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-4 sm:space-y-3">
            <motion.div variants={listItem}>
                <CustomerCard quote={quote} />
            </motion.div>
            <motion.div variants={listItem}>
                <TimelineCard quote={quote} />
            </motion.div>
            {pay ? (
                <motion.div variants={listItem}>
                    <PaymentCard pay={pay} />
                </motion.div>
            ) : null}
            {activities.length > 0 ? (
                <motion.div variants={listItem}>
                    <ActivityCard activities={activities} />
                </motion.div>
            ) : null}
        </motion.div>
    );
}

export default function ContractorQuoteDetail({ user, profileContext }: PortalPageProps): ReactElement {
    const quote = usePageProps<Quote | null>('quote', null);
    if (!quote) return <NotFound user={user} profileContext={profileContext} />;
    const customerLabel = customerName(quote.customer);
    const pay = quote.invoice ? paymentOf(quote.invoice) : null;

    // Send, Convert to invoice and Void posted to routes that do not exist: "Send" promised an email and answered
    // "Could not send quote" every time. Restore them once those routes exist.
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-quote-detail"
            title={`Quote ${quote.number}`}
            subtitle={customerLabel ? `For ${customerLabel}` : undefined}
            eyebrow="SALES"
            breadcrumbs={[{ label: 'Quotes', href: '/portal/contractor/quotes' }, { label: quote.number }]}
        >
            {quote.status === 'draft' ? (
                <motion.p
                    variants={fadeIn}
                    initial="hidden"
                    animate="visible"
                    className="mb-4 rounded-xl border border-border bg-muted/40 px-4 py-3 text-sm text-muted-foreground sm:mb-6"
                >
                    This quote is a draft, so your customer can’t see it. The portal can’t send quotes yet.
                </motion.p>
            ) : null}
            {pay ? (
                <motion.div variants={fadeIn} initial="hidden" animate="visible" className="mb-4 sm:mb-6">
                    <InvoiceBanner pay={pay} />
                </motion.div>
            ) : null}
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:gap-3">
                <MainColumn quote={quote} />
                <SideColumn quote={quote} pay={pay} />
            </div>
        </PageShell>
    );
}
