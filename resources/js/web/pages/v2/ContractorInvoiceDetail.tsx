import { useEffect, useState, type ReactElement } from 'react';
import { ArrowLeft, Download, CalendarDays, CreditCard, Clock } from 'lucide-react';
import { motion } from 'framer-motion';
import { toast } from 'sonner';
import { fadeIn } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { usePageProps } from '@/hooks/usePageProps';
import { toastXp } from '@/hooks/useXpToast';
import type { PortalPageProps } from '@/types/user';
import { ActionsCard, ClientCard, LineItemsCard, TimelineCard } from '@/web/components/invoice-detail/InvoiceCards';
import {
    currency,
    formatDate,
    invoiceAction,
    statusAccentColor,
    type Invoice,
} from '@/web/components/invoice-detail/invoiceDetail';

/** Just made: say so once, here where the PDF is, and drop it from the URL so a reload does not say it again. */
function useCreatedNotice(invoice: Invoice | null): void {
    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        if (params.get('created') !== '1' || !invoice) return undefined;
        const emailed = params.get('emailed') === '1';
        const said = window.setTimeout(() => {
            toast.success(
                emailed
                    ? `Invoice ${invoice.number} emailed to ${invoice.client?.email ?? 'your customer'}.`
                    : `Invoice ${invoice.number} created. Download the PDF to share it with your customer.`,
            );
        }, 150);
        params.delete('created');
        params.delete('emailed');
        const rest = params.toString();
        window.history.replaceState({}, '', window.location.pathname + (rest ? `?${rest}` : ''));
        return () => {
            window.clearTimeout(said);
        };
    }, [invoice]);
}

/** Made from a job (see ContractorInvoices): Back returns to that job. */
function jobFromUrl(): string | null {
    const job = new URLSearchParams(window.location.search).get('job');
    return job && /^\d+$/.test(job) ? job : null;
}

function Kpis({ invoice }: { invoice: Invoice }): ReactElement {
    const accentColor = statusAccentColor(invoice.status);
    let when: string | undefined;
    if (invoice.paid_at) when = `Paid ${formatDate(invoice.paid_at)}`;
    else if (invoice.due_at) when = `Due ${formatDate(invoice.due_at)}`;
    return (
        <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <KpiStatCard
                label="Total"
                value={currency(invoice.total, invoice.currency)}
                icon={CreditCard}
                accentColor={accentColor}
            />
            <KpiStatCard
                label="Items"
                value={invoice.items.length}
                sub={`${currency(invoice.subtotal, invoice.currency)} subtotal`}
                icon={CalendarDays}
                accentColor="sky"
            />
            <KpiStatCard
                label="Status"
                value={invoice.status.charAt(0).toUpperCase() + invoice.status.slice(1)}
                sub={when}
                icon={Clock}
                accentColor={accentColor}
            />
        </div>
    );
}

function InvoiceBody({ initial }: { initial: Invoice }): ReactElement {
    const [invoice, setInvoice] = useState(initial);
    const [busy, setBusy] = useState(false);
    const clientName = invoice.client
        ? `${invoice.client.first_name ?? ''} ${invoice.client.last_name ?? ''}`.trim()
        : 'Customer';

    const act = async (action: 'mark-paid' | 'void'): Promise<void> => {
        setBusy(true);
        try {
            const result = await invoiceAction(`/portal/contractor/invoices/${String(invoice.id)}/${action}`);
            if (!result.ok) {
                toast.error(result.message);
                return;
            }
            setInvoice((prev) => ({ ...prev, ...result.invoice }));
            toastXp(result.xp);
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <Kpis invoice={invoice} />
            <div className="grid grid-cols-1 gap-3 lg:grid-cols-[1fr_320px]">
                <div className="space-y-3">
                    <LineItemsCard invoice={invoice} />
                    {invoice.notes ? (
                        <Card className="shadow-sm">
                            <CardHeader>
                                <CardTitle className="text-base font-semibold">Notes</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">
                                    {invoice.notes}
                                </p>
                            </CardContent>
                        </Card>
                    ) : null}
                </div>
                <div className="space-y-3">
                    {invoice.client ? <ClientCard client={invoice.client} clientName={clientName} /> : null}
                    <ActionsCard
                        invoice={invoice}
                        busy={busy}
                        onAction={(action) => {
                            void act(action);
                        }}
                    />
                    <TimelineCard invoice={invoice} />
                </div>
            </div>
        </motion.div>
    );
}

function NotFound({ user, profileContext }: PortalPageProps): ReactElement {
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-invoice-detail"
            eyebrow="BILLING"
            title="Invoice"
            breadcrumbs={[{ label: 'Invoices', href: '/portal/contractor/invoices' }, { label: 'Detail' }]}
        >
            <Card className="shadow-sm">
                <CardContent className="p-8 text-center text-sm text-muted-foreground">Invoice not found.</CardContent>
            </Card>
        </PageShell>
    );
}

export default function ContractorInvoiceDetailV2({ user, profileContext }: PortalPageProps): ReactElement {
    const invoice = usePageProps<Invoice | null>('invoice', null);
    const [fromJob] = useState(jobFromUrl);
    useCreatedNotice(invoice);
    if (!invoice) return <NotFound user={user} profileContext={profileContext} />;

    const backHref = fromJob ? `/portal/contractor/projects/${fromJob}` : '/portal/contractor/invoices';
    const clientName = invoice.client
        ? `${invoice.client.first_name ?? ''} ${invoice.client.last_name ?? ''}`.trim()
        : 'Customer';
    const pdf = `/portal/contractor/invoices/${String(invoice.id)}/pdf`;
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-invoice-detail"
            title={invoice.number}
            subtitle={`${clientName} · ${formatDate(invoice.issued_at)}`}
            breadcrumbs={
                fromJob
                    ? [
                          { label: 'Jobs', href: '/portal/contractor/projects' },
                          { label: 'Job', href: backHref },
                          { label: invoice.number },
                      ]
                    : [{ label: 'Invoices', href: '/portal/contractor/invoices' }, { label: invoice.number }]
            }
            actions={
                <>
                    <Button variant="outline" asChild>
                        <a href={backHref}>
                            <ArrowLeft className="h-4 w-4" />
                            Back
                        </a>
                    </Button>
                    <Button variant="outline" asChild>
                        <a href={pdf}>
                            <Download className="h-4 w-4" />
                            PDF
                        </a>
                    </Button>
                </>
            }
        >
            <InvoiceBody initial={invoice} />
        </PageShell>
    );
}
