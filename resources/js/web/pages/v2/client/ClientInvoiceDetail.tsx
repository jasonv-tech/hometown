import type { ReactElement } from 'react';
import { ArrowLeft, Download } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import {
    InvoiceFacts,
    InvoiceHeader,
    InvoiceItems,
    InvoiceTotals,
    type InvoiceDTO,
} from '@/web/components/client-invoice/InvoiceParts';

const CLIENT_SHELL = {
    currentPage: 'client-invoices',
    navigation: clientNavGroups,
    homeHref: '/portal/client',
    profileLabel: 'Customer',
} as const;

function Actions({ invoiceId }: { invoiceId: number }): ReactElement {
    return (
        <div className="flex gap-2">
            <Button asChild variant="outline" size="sm">
                <a href="/portal/client/invoices" className="gap-1">
                    <ArrowLeft className="h-4 w-4" /> Back
                </a>
            </Button>
            <Button asChild size="sm">
                <a
                    href={`/portal/client/invoices/${String(invoiceId)}/pdf`}
                    target="_blank"
                    rel="noopener"
                    className="gap-2"
                >
                    <Download className="h-4 w-4" />
                    Download PDF
                </a>
            </Button>
        </div>
    );
}

function InvoiceCard({ invoice }: { invoice: InvoiceDTO }): ReactElement {
    return (
        <Card className="overflow-hidden shadow-sm">
            <div
                className="h-1.5 w-full"
                style={{ background: invoice.company?.brand_color ?? 'var(--primary)' }}
                aria-hidden
            />
            <InvoiceHeader invoice={invoice} />
            <CardContent className="space-y-3">
                <InvoiceFacts invoice={invoice} />
                <InvoiceItems invoice={invoice} />
                <InvoiceTotals invoice={invoice} />
                {invoice.notes ? (
                    <motion.div
                        variants={fadeIn}
                        className="rounded-lg border-l-4 border-primary bg-muted/30 p-4 text-sm"
                    >
                        <p className="font-medium text-foreground">Notes</p>
                        <p className="mt-1 whitespace-pre-wrap text-muted-foreground">{invoice.notes}</p>
                    </motion.div>
                ) : null}
            </CardContent>
        </Card>
    );
}

export default function ClientInvoiceDetail({ user, profileContext }: PortalPageProps): ReactElement {
    const invoice = usePageProps<InvoiceDTO | null>('invoice', null);
    if (!invoice) {
        return (
            <PageShell user={user} profileContext={profileContext} {...CLIENT_SHELL}>
                <Card>
                    <CardContent className="py-4 text-center text-sm text-muted-foreground">
                        Invoice not found.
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
            title={`Invoice ${invoice.number}`}
            subtitle={invoice.company?.name ? `From ${invoice.company.name}` : undefined}
            breadcrumbs={[{ label: 'Invoices', href: '/portal/client/invoices' }, { label: invoice.number }]}
            actions={<Actions invoiceId={invoice.id} />}
        >
            <motion.div
                variants={listStagger}
                initial="hidden"
                animate="visible"
                className="mx-auto max-w-3xl space-y-3"
            >
                <motion.div variants={listItem}>
                    <InvoiceCard invoice={invoice} />
                </motion.div>
            </motion.div>
        </PageShell>
    );
}
