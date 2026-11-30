import type { ReactElement, RefObject } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { X } from 'lucide-react';
import { motion } from 'framer-motion';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import { fadeIn } from '@/lib/motion';
import { EMPTY_FORM, type PrefillCustomer, type QuoteFormData } from './quotesData';

type UpdateField = <K extends keyof QuoteFormData>(field: K, value: QuoteFormData[K]) => void;

/** What is wrong with the form before it goes out, or null. */
function problemWith(form: QuoteFormData, amountCents: number): string | null {
    if (!form.customer_name.trim()) return 'Customer name is required';
    if (!form.description.trim()) return 'Add a line item description';
    if (amountCents <= 0) return 'Enter a valid amount';
    return null;
}

/** Saves it as a draft; null when it went in, else what to tell the pro. Throws when the server can't be reached. */
async function createQuote(form: QuoteFormData, amountCents: number): Promise<string | null> {
    const res = await fetch('/portal/contractor/api/quotes', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
            customer_id: form.customer_id,
            customer_name: form.customer_name,
            customer_email: form.customer_email,
            service_type: form.service_type,
            description: form.description,
            amount: amountCents / 100,
            valid_days: form.valid_days ? parseInt(form.valid_days, 10) : 30,
        }),
    });
    if (res.ok) return null;
    const body = await readJsonOrNull<{ message?: string }>(res);
    return body?.message ?? 'We couldn’t create the quote. Try again.';
}

export interface QuoteDraft {
    form: QuoteFormData;
    updateField: UpdateField;
    saving: boolean;
    create: () => Promise<void>;
}

/**
 * The quote being written. It lives with the page, so closing the form by mistake keeps what was typed. Arriving
 * from a customer's "Quote" shortcut it starts with the server's record of them, found by the id in the link.
 */
export function useQuoteDraft(prefill: PrefillCustomer | null, onCreated: () => void): QuoteDraft {
    const [form, setForm] = useState<QuoteFormData>(() =>
        prefill
            ? {
                  ...EMPTY_FORM,
                  customer_id: prefill.id,
                  customer_name: prefill.name,
                  customer_email: prefill.email ?? '',
              }
            : EMPTY_FORM,
    );
    const [saving, setSaving] = useState(false);
    const updateField = useCallback<UpdateField>((field, value) => {
        setForm((prev) => ({
            ...prev,
            [field]: value,
            // A changed name or email is someone else: the customer the link named does not apply any more, and the
            // server would send the quote to them.
            ...(field === 'customer_name' || field === 'customer_email' ? { customer_id: undefined } : {}),
        }));
    }, []);
    const create = async (): Promise<void> => {
        const amountCents = Math.round(parseFloat(form.amount || '0') * 100);
        const problem = problemWith(form, amountCents);
        if (problem) {
            toast.error(problem);
            return;
        }
        setSaving(true);
        try {
            const failed = await createQuote(form, amountCents);
            if (failed) {
                toast.error(failed);
                return;
            }
            toast.success('Quote created');
            setForm(EMPTY_FORM);
            onCreated();
            window.location.reload();
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };
    return { form, updateField, saving, create };
}

/** Opened, the form scrolls into view and the first field takes the cursor (above all when ?new=1 opened it). */
function useOpensInView(onClose: () => void): {
    cardRef: RefObject<HTMLDivElement>;
    firstInputRef: RefObject<HTMLInputElement>;
} {
    const cardRef = useRef<HTMLDivElement>(null);
    const firstInputRef = useRef<HTMLInputElement>(null);
    useEffect(() => {
        cardRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const focus = window.setTimeout(() => firstInputRef.current?.focus(), 250);
        return () => {
            window.clearTimeout(focus);
        };
    }, []);
    useEffect(() => {
        const handler = (e: KeyboardEvent): void => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('keydown', handler);
        return () => {
            document.removeEventListener('keydown', handler);
        };
    }, [onClose]);
    return { cardRef, firstInputRef };
}

function CustomerFields({
    form,
    updateField,
    firstInputRef,
}: {
    form: QuoteFormData;
    updateField: UpdateField;
    firstInputRef: RefObject<HTMLInputElement>;
}): ReactElement {
    return (
        <section>
            <p className="mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                1 · Customer
            </p>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor="q-customer-name">Customer name *</Label>
                    <Input
                        id="q-customer-name"
                        ref={firstInputRef}
                        placeholder="John Smith"
                        value={form.customer_name}
                        onChange={(e) => {
                            updateField('customer_name', e.target.value);
                        }}
                    />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="q-customer-email">Customer email</Label>
                    <Input
                        id="q-customer-email"
                        type="email"
                        placeholder="john@example.com"
                        value={form.customer_email}
                        onChange={(e) => {
                            updateField('customer_email', e.target.value);
                        }}
                    />
                </div>
            </div>
        </section>
    );
}

function ServiceFields({ form, updateField }: { form: QuoteFormData; updateField: UpdateField }): ReactElement {
    return (
        <>
            {/* SECTION 2, Service & price */}
            <section>
                <p className="mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                    2 · Service &amp; price
                </p>
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label htmlFor="q-service-type">Service type *</Label>
                        <Input
                            id="q-service-type"
                            placeholder="Lawn mowing, pressure washing, etc."
                            value={form.service_type}
                            onChange={(e) => {
                                updateField('service_type', e.target.value);
                            }}
                        />
                    </div>
                    <div className="space-y-1.5">
                        <Label htmlFor="q-amount">Amount ($) *</Label>
                        <Input
                            id="q-amount"
                            type="number"
                            min="0"
                            step="0.01"
                            placeholder="250.00"
                            value={form.amount}
                            onChange={(e) => {
                                updateField('amount', e.target.value);
                            }}
                        />
                    </div>
                    <div className="space-y-1.5 sm:col-span-2">
                        <Label htmlFor="q-description">What's included *</Label>
                        <Textarea
                            id="q-description"
                            rows={2}
                            placeholder="Describe the work: materials, hours, anything the customer should know."
                            maxLength={255}
                            value={form.description}
                            onChange={(e) => {
                                updateField('description', e.target.value);
                            }}
                        />
                    </div>
                </div>
            </section>
            {/* SECTION 3, Settings (advanced, collapsed by default visual weight) */}
            <section>
                <p className="mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                    3 · Settings
                </p>
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label htmlFor="q-valid-days">Valid for (days)</Label>
                        <Input
                            id="q-valid-days"
                            type="number"
                            min="1"
                            max="365"
                            value={form.valid_days}
                            onChange={(e) => {
                                updateField('valid_days', e.target.value);
                            }}
                        />
                        <p className="text-[11px] text-muted-foreground">How long the price holds.</p>
                    </div>
                </div>
            </section>
        </>
    );
}

export function NewQuoteForm({ draft, onClose }: { draft: QuoteDraft; onClose: () => void }): ReactElement {
    const { cardRef, firstInputRef } = useOpensInView(onClose);
    const { form, updateField, saving } = draft;
    return (
        <motion.div ref={cardRef} variants={fadeIn} initial="hidden" animate="visible">
            <Card className="mb-6 border-l-4 border-l-primary">
                <CardHeader className="flex flex-row items-start justify-between gap-3 pb-3 sm:items-center sm:pb-4">
                    <div className="min-w-0">
                        <CardTitle className="text-base font-semibold sm:text-lg">Create a new quote</CardTitle>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Who it’s for, the work and the price. It’s saved as a draft: sending quotes from the portal
                            isn’t available yet. To send one to a customer now, make it in the app.
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        className="h-8 w-8 shrink-0 p-0"
                        onClick={onClose}
                        aria-label="Close form"
                    >
                        <X className="h-4 w-4" />
                    </Button>
                </CardHeader>
                <CardContent className="space-y-3">
                    <CustomerFields form={form} updateField={updateField} firstInputRef={firstInputRef} />
                    <ServiceFields form={form} updateField={updateField} />
                </CardContent>
                {/* Sticky action bar (mobile-first): always visible at the bottom of the card. */}
                <div className="sticky bottom-0 flex flex-col-reverse gap-2 border-t border-border bg-card px-4 py-3 sm:flex-row sm:items-center sm:justify-end sm:gap-3 sm:px-6">
                    <Button variant="outline" onClick={onClose} disabled={saving} className="sm:w-auto">
                        Cancel
                    </Button>
                    <Button onClick={() => void draft.create()} disabled={saving} className="sm:w-auto">
                        {saving ? 'Saving…' : 'Create quote'}
                    </Button>
                </div>
            </Card>
        </motion.div>
    );
}
