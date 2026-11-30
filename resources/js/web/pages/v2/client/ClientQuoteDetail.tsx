import type { ReactElement } from 'react';
import { ArrowLeft } from 'lucide-react';
import { motion } from 'framer-motion';
import { listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { ActivityTimeline } from '@/web/components/shared/ActivityTimeline';
import { usePageProps, usePageFlag } from '@/hooks/usePageProps';
import { useConfirm } from '@/components/ui/ConfirmDialog';
import type { PortalPageProps } from '@/types/user';
import { ItemsTable, KeyDates, QuoteHeader, Signature, Totals } from '@/web/components/client-quote/QuoteParts';
import { DoneBanner, RespondCard, useQuoteResponse, type QuoteResponse } from '@/web/components/client-quote/Respond';
import type { QuoteDetailDTO } from '@/web/components/client-quote/types';

const CLIENT_SHELL = {
    currentPage: 'client-quotes',
    navigation: clientNavGroups,
    homeHref: '/portal/client',
    profileLabel: 'Customer',
} as const;

function QuoteCard({
    quote,
    company,
    response,
}: {
    quote: QuoteDetailDTO;
    company: string;
    response: QuoteResponse;
}): ReactElement {
    const stripeConnectEnabled = usePageFlag('stripe-connect-enabled');
    const canAct = !response.answered && quote.customer_state === 'open';
    return (
        <Card className="overflow-hidden shadow-sm">
            <div
                className="h-1.5 w-full"
                style={{ background: quote.company?.brand_color ?? 'var(--primary)' }}
                aria-hidden
            />
            <QuoteHeader quote={quote} answered={response.answered} />
            <CardContent className="space-y-3">
                <KeyDates quote={quote} />
                <ItemsTable quote={quote} />
                <Totals quote={quote} />
                {quote.terms ? (
                    <div className="rounded-lg border-l-4 border-primary bg-muted/30 p-4 text-sm">
                        <p className="font-medium text-foreground">Terms</p>
                        <p className="mt-1 whitespace-pre-wrap text-muted-foreground">{quote.terms}</p>
                    </div>
                ) : null}
                {canAct ? (
                    <RespondCard
                        quote={quote}
                        company={company}
                        stripeConnectEnabled={stripeConnectEnabled}
                        response={response}
                    />
                ) : null}
                {quote.signature ? <Signature signedAt={quote.signature.signed_at} /> : null}
            </CardContent>
        </Card>
    );
}

function QuoteBody({ quote }: { quote: QuoteDetailDTO }): ReactElement {
    const { confirm, ConfirmDialog } = useConfirm();
    const company = quote.company?.name ?? 'your pro';
    const response = useQuoteResponse(quote, company, confirm);
    return (
        <>
            {ConfirmDialog}
            <motion.div
                className="mx-auto max-w-4xl space-y-3"
                variants={listStagger}
                initial="hidden"
                animate="visible"
            >
                {response.answered ? (
                    <DoneBanner actionDone={response.answered} quote={quote} company={company} />
                ) : null}
                <motion.div variants={listItem}>
                    <QuoteCard quote={quote} company={company} response={response} />
                </motion.div>
                {quote.activities.length > 0 ? (
                    <motion.div variants={listItem}>
                        <Card className="shadow-sm">
                            <CardHeader>
                                <CardTitle className="text-base">Activity</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ActivityTimeline entries={quote.activities} maxHeight="300px" />
                            </CardContent>
                        </Card>
                    </motion.div>
                ) : null}
            </motion.div>
        </>
    );
}

export default function ClientQuoteDetail({ user, profileContext }: PortalPageProps): ReactElement {
    const quote = usePageProps<QuoteDetailDTO | null>('quote', null);
    if (!quote) {
        return (
            <PageShell user={user} profileContext={profileContext} {...CLIENT_SHELL}>
                <Card>
                    <CardContent className="py-4 text-center text-sm text-muted-foreground">
                        Quote not found.
                    </CardContent>
                </Card>
            </PageShell>
        );
    }
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            {...CLIENT_SHELL}
            title={`Quote ${quote.number}`}
            subtitle={quote.company?.name ? `From ${quote.company.name}` : undefined}
            breadcrumbs={[{ label: 'Quotes', href: '/portal/client/quotes' }, { label: quote.number }]}
            actions={
                <Button asChild variant="outline" size="sm">
                    <a href="/portal/client/quotes" className="gap-1">
                        <ArrowLeft className="h-4 w-4" /> Back
                    </a>
                </Button>
            }
        >
            <QuoteBody quote={quote} />
        </PageShell>
    );
}
