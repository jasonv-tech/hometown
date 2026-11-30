import type { FormEvent, ReactElement } from 'react';
import { useState } from 'react';
import { Loader2 } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { csrfToken } from '@/lib/csrf';
import { formatDollars } from '@/lib/formatters';
import { readJsonOrNull } from '@/lib/json';
import type { OpenInvoice } from './paymentsData';

const METHODS = [
    { value: 'cash', label: 'Cash' },
    { value: 'check', label: 'Check' },
    { value: 'transfer', label: 'Bank transfer' },
    { value: 'other', label: 'Other (Venmo, PayPal…)' },
] as const;

const NO_INVOICE = 'none';

const EMPTY_FORM = { invoice: NO_INVOICE, customer: '', amount: '', method: 'cash', checkNumber: '', notes: '' };

type PaymentForm = typeof EMPTY_FORM;
type SetField = (key: keyof PaymentForm) => (value: string) => void;

/** Records it; null when it went in, else what to tell the pro. Throws when the server can't be reached. */
async function recordPayment(form: PaymentForm, amount: number): Promise<string | null> {
    const res = await fetch('/portal/contractor/api/payments/manual', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
            invoice_id: form.invoice === NO_INVOICE ? null : Number(form.invoice),
            customer_name: form.customer.trim(),
            amount,
            provider: form.method,
            check_number: form.method === 'check' ? form.checkNumber.trim() || null : null,
            notes: form.notes.trim() || null,
        }),
    });
    if (res.ok) return null;
    const body = await readJsonOrNull<{ message?: string }>(res);
    return body?.message ?? 'We couldn’t record the payment. Try again.';
}

function InvoicePicker({
    form,
    openInvoices,
    pickInvoice,
}: {
    form: PaymentForm;
    openInvoices: OpenInvoice[];
    pickInvoice: (value: string) => void;
}): ReactElement {
    return (
        <div className="space-y-1.5 sm:col-span-2">
            <Label htmlFor="pay-invoice">For invoice</Label>
            <Select value={form.invoice} onValueChange={pickInvoice}>
                <SelectTrigger id="pay-invoice" className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={NO_INVOICE}>Not for an invoice</SelectItem>
                    {openInvoices.map((i) => (
                        <SelectItem key={i.id} value={String(i.id)}>
                            {i.number} · {i.customer_name ?? 'No name'} ·{' '}
                            {i.balance < i.total
                                ? `${formatDollars(i.balance)} of ${formatDollars(i.total)} owed`
                                : formatDollars(i.total)}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <p className="text-xs text-muted-foreground">If this covers the invoice, it’s marked paid.</p>
        </div>
    );
}

function WhoAndHowMuch({ form, set }: { form: PaymentForm; set: SetField }): ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="pay-customer">Who paid</Label>
                <Input
                    id="pay-customer"
                    value={form.customer}
                    onChange={(e) => {
                        set('customer')(e.target.value);
                    }}
                    placeholder="e.g. Maria Lopez"
                    autoComplete="off"
                />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="pay-amount">Amount ($)</Label>
                <Input
                    id="pay-amount"
                    type="number"
                    inputMode="decimal"
                    step="0.01"
                    min="0.01"
                    value={form.amount}
                    onChange={(e) => {
                        set('amount')(e.target.value);
                    }}
                    placeholder="250.00"
                />
            </div>
        </>
    );
}

/** The method, and the check's number or a note. */
function Method({ form, set }: { form: PaymentForm; set: SetField }): ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="pay-method">Method</Label>
                <Select value={form.method} onValueChange={set('method')}>
                    <SelectTrigger id="pay-method" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {METHODS.map((m) => (
                            <SelectItem key={m.value} value={m.value}>
                                {m.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
            {form.method === 'check' ? (
                <div className="space-y-1.5">
                    <Label htmlFor="pay-check">Check number</Label>
                    <Input
                        id="pay-check"
                        value={form.checkNumber}
                        onChange={(e) => {
                            set('checkNumber')(e.target.value);
                        }}
                        placeholder="1234"
                        autoComplete="off"
                    />
                </div>
            ) : (
                <div className="space-y-1.5">
                    <Label htmlFor="pay-notes">Note</Label>
                    <Input
                        id="pay-notes"
                        value={form.notes}
                        onChange={(e) => {
                            set('notes')(e.target.value);
                        }}
                        placeholder="e.g. Paid through Zelle"
                    />
                </div>
            )}
            {form.method === 'check' ? (
                <div className="space-y-1.5 sm:col-span-2">
                    <Label htmlFor="pay-notes">Note</Label>
                    <Input
                        id="pay-notes"
                        value={form.notes}
                        onChange={(e) => {
                            set('notes')(e.target.value);
                        }}
                        placeholder="Optional"
                    />
                </div>
            ) : null}
        </>
    );
}

/** The form, fresh each time the dialog opens. */
function PaymentFormBody({
    openInvoices,
    onClose,
}: {
    openInvoices: OpenInvoice[];
    onClose: () => void;
}): ReactElement {
    const [saving, setSaving] = useState(false);
    const [form, setForm] = useState(EMPTY_FORM);
    const set: SetField = (key) => (value) => {
        setForm((f) => ({ ...f, [key]: value }));
    };
    // Paying an invoice: who paid and how much come from it, and it is marked paid when the money covers it.
    const pickInvoice = (value: string): void => {
        const invoice = openInvoices.find((i) => String(i.id) === value);
        setForm((f) => ({
            ...f,
            invoice: value,
            customer: invoice?.customer_name ?? f.customer,
            amount: invoice ? invoice.balance.toFixed(2) : f.amount,
        }));
    };
    const save = async (event: FormEvent): Promise<void> => {
        event.preventDefault();
        const amount = parseFloat(form.amount);
        if (!form.customer.trim() || !(amount > 0)) {
            toast.error('Add who paid and how much.');
            return;
        }
        setSaving(true);
        try {
            const failed = await recordPayment(form, amount);
            if (failed) {
                toast.error(failed);
                return;
            }
            toast.success('Payment recorded.');
            onClose();
            window.location.reload();
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };
    return (
        <form onSubmit={(e) => void save(e)} className="grid gap-4 sm:grid-cols-2">
            {openInvoices.length > 0 ? (
                <InvoicePicker form={form} openInvoices={openInvoices} pickInvoice={pickInvoice} />
            ) : null}
            <WhoAndHowMuch form={form} set={set} />
            <Method form={form} set={set} />
            <DialogFooter className="sm:col-span-2">
                <Button type="button" variant="outline" onClick={onClose}>
                    Cancel
                </Button>
                <Button type="submit" disabled={saving}>
                    {saving ? <Loader2 className="h-4 w-4 animate-spin" /> : null}
                    {saving ? 'Saving…' : 'Record payment'}
                </Button>
            </DialogFooter>
        </form>
    );
}

export function RecordPaymentDialog({
    open,
    onOpenChange,
    openInvoices,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    openInvoices: OpenInvoice[];
}): ReactElement {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Record a payment</DialogTitle>
                    <DialogDescription>A payment a customer made to you outside the app.</DialogDescription>
                </DialogHeader>
                <PaymentFormBody
                    openInvoices={openInvoices}
                    onClose={() => {
                        onOpenChange(false);
                    }}
                />
            </DialogContent>
        </Dialog>
    );
}
