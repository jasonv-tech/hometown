import * as React from 'react';
import { router } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/admin/ui/card';
import { Button } from '@/admin/ui/button';
import { Input } from '@/admin/ui/input';
import { Select } from '@/admin/ui/select';
import { Textarea } from '@/admin/ui/textarea';

/** The submit both grant forms share: the row goes in, and the form clears for the next pro. */
function useGrantForm<T extends { email: string; note: string }>(
    url: string,
    initial: T,
    payload: (form: T) => Record<string, string | number>,
) {
    const [form, setForm] = React.useState(initial);
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        router.post(url, payload(form), {
            preserveScroll: true,
            onSuccess: () => {
                setForm({ ...form, email: '', note: '' });
            },
        });
    };

    return { form, setForm, submit };
}

interface GrantCardProps {
    title: string;
    submitLabel: string;
    email: string;
    note: string;
    onEmail: (email: string) => void;
    onNote: (note: string) => void;
    onSubmit: (event: React.FormEvent) => void;
    children: React.ReactNode;
}

/** A grant to one pro by email, with what is granted in between and the reason the row keeps last. */
function GrantCard({ title, submitLabel, email, note, onEmail, onNote, onSubmit, children }: GrantCardProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={onSubmit} className="grid gap-3">
                    <Input
                        type="email"
                        required
                        placeholder="pro@example.com"
                        value={email}
                        onChange={(e) => {
                            onEmail(e.target.value);
                        }}
                        aria-label="Pro's email"
                    />
                    {children}
                    <Input
                        required
                        minLength={3}
                        placeholder="Why"
                        value={note}
                        onChange={(e) => {
                            onNote(e.target.value);
                        }}
                        aria-label="Reason"
                    />
                    <Button type="submit">{submitLabel}</Button>
                </form>
            </CardContent>
        </Card>
    );
}

/** Give a pro a feature for a time, with the reason the row keeps. */
export function EntitlementForm(): React.ReactElement {
    const { form, setForm, submit } = useGrantForm(
        '/dashboard/v2/store/entitlements',
        { email: '', feature: 'bundle.workforce', days: '30', note: '' },
        (f) => ({ ...f, days: Number(f.days) }),
    );

    return (
        <GrantCard
            title="Grant a feature"
            submitLabel="Grant"
            email={form.email}
            note={form.note}
            onEmail={(email) => {
                setForm({ ...form, email });
            }}
            onNote={(note) => {
                setForm({ ...form, note });
            }}
            onSubmit={submit}
        >
            <Input
                required
                value={form.feature}
                onChange={(e) => {
                    setForm({ ...form, feature: e.target.value });
                }}
                aria-label="Feature"
            />
            <Select
                value={form.days}
                onChange={(e) => {
                    setForm({ ...form, days: e.target.value });
                }}
                aria-label="For how long"
            >
                {['7', '30', '90', '180', '365'].map((d) => (
                    <option key={d} value={d}>
                        {d} days
                    </option>
                ))}
            </Select>
        </GrantCard>
    );
}

/** Give a pro credits for the app, valid for a year. */
export function CreditForm(): React.ReactElement {
    const { form, setForm, submit } = useGrantForm(
        '/dashboard/v2/store/credits',
        { email: '', credits: '500', note: '' },
        (f) => ({ ...f, credits: Number(f.credits) }),
    );

    return (
        <GrantCard
            title="Give credits"
            submitLabel="Give"
            email={form.email}
            note={form.note}
            onEmail={(email) => {
                setForm({ ...form, email });
            }}
            onNote={(note) => {
                setForm({ ...form, note });
            }}
            onSubmit={submit}
        >
            <Input
                type="number"
                min={1}
                required
                value={form.credits}
                onChange={(e) => {
                    setForm({ ...form, credits: e.target.value });
                }}
                aria-label="Credits"
            />
        </GrantCard>
    );
}

/** Import the cards' texts as JSON, all or nothing. */
export function TranslationForm(): React.ReactElement {
    const [cards, setCards] = React.useState('');
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        router.post(
            '/dashboard/v2/store/translations',
            { cards },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setCards('');
                },
            },
        );
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Import card texts</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid gap-3">
                    <Textarea
                        rows={6}
                        required
                        value={cards}
                        onChange={(e) => {
                            setCards(e.target.value);
                        }}
                        placeholder='{"photo-estimate-ai": {"es": {"name": "…", "tagline": "…", "description": "…"}}}'
                        aria-label="Cards as JSON"
                    />
                    <Button type="submit">Import</Button>
                </form>
            </CardContent>
        </Card>
    );
}
