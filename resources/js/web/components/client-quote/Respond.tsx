import type { ReactElement } from 'react';
import { useState } from 'react';
import { motion } from 'framer-motion';
import { Banknote, CheckCircle, CreditCard, XCircle } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import type { useConfirm } from '@/components/ui/ConfirmDialog';
import { csrfToken } from '@/lib/csrf';
import { formatCurrency, formatPhone } from '@/lib/formatters';
import { readJsonOrNull } from '@/lib/json';
import { fadeIn } from '@/lib/motion';
import { cn } from '@/lib/utils';
import { centsToUsd, type QuoteDetailDTO } from './types';

export type Answer = 'approved' | 'declined';
type Confirm = ReturnType<typeof useConfirm>['confirm'];

const UNREACHABLE = 'Your response didn’t go through. Check your internet connection and try again.';

/** Sends the answer; null when it went in, else what to tell the customer. Throws when the server can't be reached. */
async function answer(quoteId: number, action: 'approve' | 'decline'): Promise<string | null> {
    const res = await fetch(`/portal/client/quotes/${String(quoteId)}/${action}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (res.ok) return null;
    // QuoteService explains a refusal ("This quote expired on …"); anything else is ours.
    const data = await readJsonOrNull<{ message?: string }>(res);
    return res.status === 422 && data?.message
        ? data.message
        : 'Your response didn’t go through. Try again in a few minutes.';
}

export interface QuoteResponse {
    approving: boolean;
    declining: boolean;
    answered: Answer | null;
    approve: () => Promise<void>;
    decline: () => Promise<void>;
}

export function useQuoteResponse(quote: QuoteDetailDTO, company: string, confirm: Confirm): QuoteResponse {
    const [sending, setSending] = useState<'approve' | 'decline' | null>(null);
    const [answered, setAnswered] = useState<Answer | null>(null);
    const send = async (action: 'approve' | 'decline'): Promise<void> => {
        setSending(action);
        try {
            const failed = await answer(quote.id, action);
            if (failed) toast.error(failed);
            else setAnswered(action === 'approve' ? 'approved' : 'declined');
        } catch {
            toast.error(UNREACHABLE);
        } finally {
            setSending(null);
        }
    };
    return {
        approving: sending === 'approve',
        declining: sending === 'decline',
        answered,
        approve: async () => {
            const ok = await confirm({
                title: 'Approve this quote',
                description: 'You agree to the prices and terms in this quote.',
                confirmLabel: 'Approve quote',
                variant: 'info',
            });
            if (ok) await send('approve');
        },
        decline: async () => {
            const ok = await confirm({
                title: 'Decline this quote',
                description: `You cannot undo this. If you change your mind, ${company} can send you a new quote.`,
                confirmLabel: 'Decline quote',
                variant: 'danger',
            });
            if (ok) await send('decline');
        },
    };
}

function doneMessage(actionDone: Answer, quote: QuoteDetailDTO, company: string): string {
    if (actionDone === 'declined') return 'Quote declined.';
    return quote.deposit_cents > 0
        ? `Quote approved. Contact ${company} to schedule the work and pay the ${formatCurrency(centsToUsd(quote.deposit_cents))} deposit.`
        : `Quote approved. Contact ${company} to schedule the work.`;
}

export function DoneBanner({
    actionDone,
    quote,
    company,
}: {
    actionDone: Answer;
    quote: QuoteDetailDTO;
    company: string;
}): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            className={cn(
                'rounded-lg border p-4 text-sm font-medium',
                actionDone === 'approved'
                    ? 'border-success/30 bg-success/10 text-success-ink'
                    : 'border-destructive/30 bg-destructive/10 text-danger-ink',
            )}
        >
            {doneMessage(actionDone, quote, company)}
        </motion.div>
    );
}

/** How to reach the pro to settle the deposit: their phone first, else their email. */
function arrangeIt(quote: QuoteDetailDTO): string {
    if (quote.company?.business_phone) return `. Call ${formatPhone(quote.company.business_phone)} to arrange it.`;
    if (quote.company?.business_email) return `. Email ${quote.company.business_email} to arrange it.`;
    return '.';
}

function DepositOptions({
    quote,
    company,
    stripeConnectEnabled,
}: {
    quote: QuoteDetailDTO;
    company: string;
    stripeConnectEnabled: boolean;
}): ReactElement {
    return (
        <div className="mt-4 space-y-3 border-t border-border pt-4">
            <h4 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">Paying the deposit</h4>
            {stripeConnectEnabled ? (
                <div className="flex items-start gap-3 rounded-lg border border-dashed border-border p-4 opacity-75">
                    <CreditCard className="mt-0.5 h-5 w-5 text-foreground" />
                    <div>
                        <p className="text-sm font-medium text-foreground">Pay with card</p>
                        <p className="text-xs text-muted-foreground">
                            Online card payments are being set up for {company} and aren't available yet.
                        </p>
                    </div>
                </div>
            ) : null}
            <div className="flex items-start gap-3 rounded-lg border border-border bg-muted/30 p-4">
                <Banknote className="mt-0.5 h-5 w-5 text-success-ink" />
                <div>
                    <p className="text-sm font-medium text-foreground">Pay {company} directly</p>
                    <p className="text-xs text-muted-foreground">
                        After you approve, pay {company} by cash, check, or bank transfer
                        {arrangeIt(quote)}
                    </p>
                </div>
            </div>
        </div>
    );
}

export function RespondCard({
    quote,
    company,
    stripeConnectEnabled,
    response,
}: {
    quote: QuoteDetailDTO;
    company: string;
    stripeConnectEnabled: boolean;
    response: QuoteResponse;
}): ReactElement {
    const busy = response.approving || response.declining;
    return (
        <motion.div variants={fadeIn} className="space-y-4 rounded-lg border border-border bg-card p-5 shadow-sm">
            <h3 className="text-sm font-semibold text-foreground">Ready to respond?</h3>
            <div className="flex flex-col gap-3 sm:flex-row">
                <Button onClick={() => void response.approve()} disabled={busy} className="gap-2">
                    <CheckCircle className="h-4 w-4" />
                    {response.approving ? 'Approving…' : 'Approve quote'}
                </Button>
                <Button
                    variant="outline"
                    onClick={() => void response.decline()}
                    disabled={busy}
                    className="gap-2 text-destructive hover:text-destructive"
                >
                    <XCircle className="h-4 w-4" />
                    {response.declining ? 'Declining…' : 'Decline'}
                </Button>
            </div>
            {quote.deposit_cents > 0 ? (
                <DepositOptions quote={quote} company={company} stripeConnectEnabled={stripeConnectEnabled} />
            ) : null}
        </motion.div>
    );
}
