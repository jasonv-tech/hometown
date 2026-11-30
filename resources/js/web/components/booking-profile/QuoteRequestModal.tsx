import type { FormEvent, ReactElement } from 'react';
import { useState } from 'react';
import { Send } from 'lucide-react';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { missingFrom, reachBy, sendQuoteRequest } from './requests';
import type { QuoteRequestForm } from './types';

const EMPTY: QuoteRequestForm = { name: '', email: '', phone: '', service: '', description: '' };

interface FieldsProps {
    form: QuoteRequestForm;
    update: (key: keyof QuoteRequestForm, value: string) => void;
    website: string;
    onWebsite: (value: string) => void;
}

function Fields({ form, update, website, onWebsite }: FieldsProps): ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="rq-name">Your name</Label>
                <Input
                    id="rq-name"
                    autoComplete="name"
                    value={form.name}
                    onChange={(e) => {
                        update('name', e.target.value);
                    }}
                />
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor="rq-email">Email</Label>
                    <Input
                        id="rq-email"
                        type="email"
                        autoComplete="email"
                        value={form.email}
                        onChange={(e) => {
                            update('email', e.target.value);
                        }}
                    />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="rq-phone">Phone</Label>
                    <Input
                        id="rq-phone"
                        type="tel"
                        autoComplete="tel"
                        value={form.phone}
                        onChange={(e) => {
                            update('phone', e.target.value);
                        }}
                    />
                </div>
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="rq-service">The job, in a few words (optional)</Label>
                <Input
                    id="rq-service"
                    value={form.service}
                    placeholder="Replace a fence gate"
                    onChange={(e) => {
                        update('service', e.target.value);
                    }}
                />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="rq-desc">What you need done</Label>
                <Textarea
                    id="rq-desc"
                    value={form.description}
                    rows={4}
                    maxLength={1000}
                    placeholder="Size, materials, when you’d like it done, anything that helps them price it."
                    onChange={(e) => {
                        update('description', e.target.value);
                    }}
                />
            </div>
            {/* Left empty by people; bots fill every field they find. */}
            <div className="hidden" aria-hidden="true">
                <label htmlFor="rq-website">Website</label>
                <input
                    id="rq-website"
                    tabIndex={-1}
                    autoComplete="off"
                    value={website}
                    onChange={(e) => {
                        onWebsite(e.target.value);
                    }}
                />
            </div>
        </>
    );
}

function Sent({
    companyName,
    form,
    onClose,
}: {
    companyName: string;
    form: QuoteRequestForm;
    onClose: () => void;
}): ReactElement {
    return (
        <div className="py-2 text-center">
            <DialogHeader>
                <DialogTitle>Request sent</DialogTitle>
                <DialogDescription>
                    {companyName} has your request and can reach you {reachBy(form)}.
                </DialogDescription>
            </DialogHeader>
            <Button className="mt-6 w-full" onClick={onClose}>
                Done
            </Button>
        </div>
    );
}

export function QuoteRequestModal({
    companyName,
    slug,
    onClose,
}: {
    companyName: string;
    slug: string;
    onClose: () => void;
}): ReactElement {
    const [form, setForm] = useState<QuoteRequestForm>(EMPTY);
    const [website, setWebsite] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [sent, setSent] = useState(false);

    const update = (key: keyof QuoteRequestForm, value: string): void => {
        setForm((prev) => ({ ...prev, [key]: value }));
    };

    const submit = async (e: FormEvent): Promise<void> => {
        e.preventDefault();
        const missing = missingFrom(form);
        if (missing) {
            setError(missing);
            return;
        }
        setSubmitting(true);
        setError(null);
        try {
            const failed = await sendQuoteRequest(slug, form, website);
            if (failed) setError(failed);
            else setSent(true);
        } catch {
            setError('We couldn’t send your request. Check your connection and try again.');
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
        >
            <DialogContent className="max-h-[90vh] max-w-lg overflow-y-auto">
                {sent ? (
                    <Sent companyName={companyName} form={form} onClose={onClose} />
                ) : (
                    <form onSubmit={(e) => void submit(e)} className="space-y-4" noValidate>
                        <DialogHeader>
                            <DialogTitle>Request a quote</DialogTitle>
                            <DialogDescription>
                                Tell {companyName} what you need so they can price it.
                            </DialogDescription>
                        </DialogHeader>
                        <Fields form={form} update={update} website={website} onWebsite={setWebsite} />
                        {error ? (
                            <p role="alert" className="text-sm text-destructive">
                                {error}
                            </p>
                        ) : null}
                        <Button type="submit" className="h-11 w-full gap-1.5" disabled={submitting}>
                            <Send className="h-4 w-4" />
                            {submitting ? 'Sending…' : 'Send request'}
                        </Button>
                        <p className="text-center text-xs text-muted-foreground">
                            We share your request only with {companyName}.
                        </p>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
