import type { FormEvent, ReactElement } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { SignaturePad } from '@/components/ui/SignaturePad';
import { NOT_SENT, answer, money, type PublicQuoteData } from './quoteData';

type Busy = 'approve' | 'decline' | null;

/** Sends the customer's answer; the answered quote goes up, a refusal or failure is said under the button. */
function useAnswer(quote: PublicQuoteData, onAnswered: (quote: PublicQuoteData) => void) {
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState<Busy>(null);
    const submit = async (action: 'approve' | 'decline', body: Record<string, unknown>): Promise<void> => {
        setBusy(action);
        setError(null);
        try {
            const result = await answer(`/q/${encodeURIComponent(quote.token)}/${action}`, body);
            if (result.quote && result.quote.state !== 'open') {
                onAnswered(result.quote);
                return;
            }
            setError(result.refusal ?? NOT_SENT);
        } catch (e) {
            setError(e instanceof Error ? e.message : NOT_SENT);
        }
        setBusy(null);
    };
    return { error, busy, submit };
}

function Intro({ quote, company }: { quote: PublicQuoteData; company: string }): ReactElement {
    const deposit = quote.deposit_cents > 0 ? money(quote.deposit_cents, quote.currency) : null;
    return (
        <div>
            <h2
                id="approve-heading"
                tabIndex={-1}
                className="scroll-mt-4 font-display text-lg font-semibold text-foreground outline-none"
            >
                Approve this quote
            </h2>
            <p className="mt-1 text-sm text-pretty text-muted-foreground">
                Sign below to approve this quote for {money(quote.total_cents, quote.currency)}. This page does not take
                payment
                {deposit ? `; you pay the ${deposit} deposit directly to ${company}.` : '.'}
            </p>
            {quote.preview ? (
                <p className="mt-2 text-sm font-medium text-foreground">Only your customer can approve or decline.</p>
            ) : null}
        </div>
    );
}

/** The consent line, a failure if there was one, and the button. */
function SubmitRow({ quote, error, busy }: { quote: PublicQuoteData; error: string | null; busy: Busy }): ReactElement {
    return (
        <div className="space-y-3">
            <p className="text-xs text-pretty text-muted-foreground">
                By selecting Approve and sign, you agree to this quote
                {quote.terms ? ' and its terms' : ''}, and you sign it electronically.
            </p>
            {error ? (
                <p role="alert" className="text-sm font-medium text-destructive">
                    {error}
                </p>
            ) : null}
            <Button
                type="submit"
                size="lg"
                loading={busy === 'approve'}
                disabled={busy !== null}
                className="w-full sm:w-auto"
            >
                Approve and sign
            </Button>
        </div>
    );
}

interface SignProps {
    quote: PublicQuoteData;
    company: string;
    error: string | null;
    busy: Busy;
    onApprove: (name: string, signature: string) => void;
}

/** The name and signature, each said missing beside itself; in a preview the pro sees it with nothing to press. */
function SignForm({ quote, company, error, busy, onApprove }: SignProps): ReactElement {
    const [name, setName] = useState(quote.customer.name ?? '');
    const [signature, setSignature] = useState('');
    const [nameError, setNameError] = useState<string | null>(null);
    const [signatureError, setSignatureError] = useState<string | null>(null);
    const nameRef = useRef<HTMLInputElement>(null);
    const onSignature = (image: string): void => {
        setSignature(image);
        if (image) setSignatureError(null);
    };
    const approve = (e: FormEvent): void => {
        e.preventDefault();
        const missingName = !name.trim();
        setNameError(missingName ? 'Enter your full name.' : null);
        setSignatureError(signature ? null : 'Add your signature before you approve.');
        if (missingName) {
            nameRef.current?.focus();
            return;
        }
        if (!signature) {
            document.querySelector<HTMLButtonElement>('#signature button[aria-pressed="true"]')?.focus();
            return;
        }
        onApprove(name.trim(), signature);
    };
    return (
        <form onSubmit={approve} noValidate className="space-y-6">
            <fieldset disabled={quote.preview} className="min-w-0 space-y-6">
                <Intro quote={quote} company={company} />
                <div className="space-y-2">
                    <label htmlFor="signer-name" className="block text-sm font-medium text-foreground">
                        Full name
                    </label>
                    <Input
                        id="signer-name"
                        ref={nameRef}
                        value={name}
                        onChange={(e) => {
                            setName(e.target.value);
                            if (e.target.value.trim()) setNameError(null);
                        }}
                        autoComplete="name"
                        maxLength={200}
                        aria-invalid={nameError !== null}
                        aria-describedby={nameError ? 'signer-name-error' : undefined}
                        className="h-11 max-w-md"
                    />
                    {nameError ? (
                        <p id="signer-name-error" className="text-sm text-destructive">
                            {nameError}
                        </p>
                    ) : null}
                </div>
                <div id="signature" className="space-y-2">
                    <p className="text-sm font-medium text-foreground">Signature</p>
                    <SignaturePad name={name} onChange={onSignature} error={signatureError} className="max-w-md" />
                </div>
                <SubmitRow quote={quote} error={error} busy={busy} />
            </fieldset>
        </form>
    );
}

interface DeclineProps {
    company: string;
    busy: Busy;
    onDecline: (reason: string | null) => void;
    onCancel: () => void;
}

/** The reason, optional, and what declining means; it opens on the reason. */
function DeclineBox({ company, busy, onDecline, onCancel }: DeclineProps): ReactElement {
    const [reason, setReason] = useState('');
    const reasonRef = useRef<HTMLTextAreaElement>(null);
    useEffect(() => {
        reasonRef.current?.focus();
    }, []);
    return (
        <div className="space-y-3">
            <label htmlFor="decline-reason" className="block text-sm font-medium text-foreground">
                Reason for declining <span className="font-normal text-muted-foreground">(optional)</span>
            </label>
            <Textarea
                id="decline-reason"
                value={reason}
                onChange={(e) => {
                    setReason(e.target.value);
                }}
                maxLength={1000}
                rows={3}
                className="max-w-md rounded-lg"
                aria-describedby="decline-note"
                ref={reasonRef}
            />
            <p id="decline-note" className="text-xs text-muted-foreground">
                You cannot undo this. If you change your mind, {company} can send you a new quote.
            </p>
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="lg"
                    loading={busy === 'decline'}
                    disabled={busy !== null}
                    onClick={() => {
                        onDecline(reason.trim() || null);
                    }}
                    className="border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive"
                >
                    Decline quote
                </Button>
                <Button type="button" variant="ghost" size="lg" disabled={busy !== null} onClick={onCancel}>
                    Cancel
                </Button>
            </div>
        </div>
    );
}

export function ApprovalCard({
    quote,
    company,
    onAnswered,
}: {
    quote: PublicQuoteData;
    company: string;
    onAnswered: (quote: PublicQuoteData) => void;
}): ReactElement {
    const { error, busy, submit } = useAnswer(quote, onAnswered);
    const [declining, setDeclining] = useState(false);
    return (
        <Card id="approve" className="scroll-mt-4 print:hidden">
            <CardContent className="p-5 sm:p-8">
                <SignForm
                    quote={quote}
                    company={company}
                    error={error}
                    busy={busy}
                    onApprove={(name, signature) => {
                        void submit('approve', { signed_by_name: name, signature_image: signature });
                    }}
                />
                {quote.preview ? null : (
                    <div className="mt-6 border-t border-border pt-6">
                        {declining ? (
                            <DeclineBox
                                company={company}
                                busy={busy}
                                onDecline={(reason) => {
                                    void submit('decline', { reason });
                                }}
                                onCancel={() => {
                                    setDeclining(false);
                                }}
                            />
                        ) : (
                            <button
                                type="button"
                                onClick={() => {
                                    setDeclining(true);
                                }}
                                className="inline-flex min-h-11 items-center rounded-sm text-sm text-muted-foreground underline underline-offset-4 outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                            >
                                Decline this quote
                            </button>
                        )}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
