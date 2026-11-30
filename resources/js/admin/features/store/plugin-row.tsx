import * as React from 'react';
import { router } from '@inertiajs/react';
import { Badge, type BadgeProps } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Input } from '@/admin/ui/input';
import { Select } from '@/admin/ui/select';
import type { AdminPlugin } from './types';

const TONE: Record<AdminPlugin['status'], BadgeProps['tone']> = {
    draft: 'neutral',
    review: 'info',
    published: 'success',
    retired: 'warning',
};

type PluginForm = Pick<AdminPlugin, 'status' | 'monthly_price_cents' | 'one_time_price_cents' | 'ai_monthly_price_cents' | 'included_credits'> & {
    stripe_price_id: string;
    stripe_one_time_price_id: string;
    stripe_ai_price_id: string;
    apple_sku: string;
    google_sku: string;
};
type Cents = 'monthly_price_cents' | 'one_time_price_cents' | 'ai_monthly_price_cents';
type SetField = (key: keyof PluginForm) => (event: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => void;

/** A field with its name above it, so a phone shows what each box is for. */
function Field({ label, children }: { label: string; children: React.ReactNode }): React.ReactElement {
    return (
        <label className="grid gap-1.5">
            <span className="text-xs font-medium text-[hsl(var(--v2-fg-muted))]">{label}</span>
            {children}
        </label>
    );
}

/** A price typed in dollars and kept in cents, as the server stores it. */
function DollarField({ label, cents, onCents }: { label: string; cents: number; onCents: (cents: number) => void }): React.ReactElement {
    const [dollars, setDollars] = React.useState((cents / 100).toFixed(2));
    return (
        <Field label={label}>
            <Input
                type="text"
                inputMode="decimal"
                value={dollars}
                onChange={(event) => {
                    setDollars(event.target.value);
                    const value = Math.round(Number(event.target.value) * 100);
                    if (Number.isFinite(value) && value >= 0) onCents(value);
                }}
            />
        </Field>
    );
}

/** One plugin's state, price and store ids, edited in place and saved together. */
export function PluginRow({ plugin }: { plugin: AdminPlugin }): React.ReactElement {
    const [form, setForm] = React.useState<PluginForm>({
        status: plugin.status,
        monthly_price_cents: plugin.monthly_price_cents,
        one_time_price_cents: plugin.one_time_price_cents,
        ai_monthly_price_cents: plugin.ai_monthly_price_cents,
        included_credits: plugin.included_credits,
        stripe_price_id: plugin.stripe_price_id ?? '',
        stripe_one_time_price_id: plugin.stripe_one_time_price_id ?? '',
        stripe_ai_price_id: plugin.stripe_ai_price_id ?? '',
        apple_sku: plugin.apple_sku ?? '',
        google_sku: plugin.google_sku ?? '',
    });
    const model = plugin.pricing_model;
    const cents = (key: Cents) => (value: number): void => {
        setForm({ ...form, [key]: value });
    };
    const set: SetField = (key) => (event) => {
        setForm({ ...form, [key]: event.target.type === 'number' ? Number(event.target.value) : event.target.value });
    };
    const save = (): void => {
        router.patch(
            `/dashboard/v2/store/plugins/${String(plugin.id)}`,
            {
                ...form,
                stripe_price_id: form.stripe_price_id || null,
                stripe_one_time_price_id: form.stripe_one_time_price_id || null,
                stripe_ai_price_id: form.stripe_ai_price_id || null,
                apple_sku: form.apple_sku || null,
                google_sku: form.google_sku || null,
            },
            { preserveScroll: true },
        );
    };

    return (
        <li className="grid gap-4 p-4 sm:p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="font-semibold">{plugin.name}</p>
                    <p className="mt-0.5 text-xs break-all text-[hsl(var(--v2-fg-muted))]">
                        {plugin.slug} · {plugin.kind} · {plugin.locales.join(', ') || 'no cards'}
                    </p>
                </div>
                <div className="flex items-center gap-3 text-xs text-[hsl(var(--v2-fg-muted))]">
                    <span className="tabular-nums">On for {plugin.installs.toLocaleString()}</span>
                    <Badge tone={TONE[plugin.status]}>{plugin.status}</Badge>
                </div>
            </div>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Field label="State">
                    <Select value={form.status} onChange={set('status')}>
                        <option value="draft">Draft</option>
                        <option value="review">In review</option>
                        <option value="published">Published</option>
                        <option value="retired">Retired</option>
                    </Select>
                </Field>
                {model === 'monthly' ? (
                    <>
                        <DollarField label="Price a month (USD)" cents={form.monthly_price_cents} onCents={cents('monthly_price_cents')} />
                        <Field label="Credits included a month">
                            <Input type="number" min={0} value={form.included_credits} onChange={set('included_credits')} />
                        </Field>
                        <Field label="Stripe price">
                            <Input value={form.stripe_price_id} onChange={set('stripe_price_id')} placeholder="price_…" />
                        </Field>
                        <Field label="App Store product">
                            <Input value={form.apple_sku} onChange={set('apple_sku')} />
                        </Field>
                        <Field label="Google Play product">
                            <Input value={form.google_sku} onChange={set('google_sku')} />
                        </Field>
                    </>
                ) : null}
                {model === 'one_time' ? (
                    <>
                        <DollarField label="Price, paid once (USD)" cents={form.one_time_price_cents} onCents={cents('one_time_price_cents')} />
                        <Field label="Stripe price, paid once">
                            <Input value={form.stripe_one_time_price_id} onChange={set('stripe_one_time_price_id')} placeholder="price_…" />
                        </Field>
                        <DollarField label="AI, a month (USD)" cents={form.ai_monthly_price_cents} onCents={cents('ai_monthly_price_cents')} />
                        <Field label="Credits included with the AI, a month">
                            <Input type="number" min={0} value={form.included_credits} onChange={set('included_credits')} />
                        </Field>
                        <Field label="Stripe price of the AI">
                            <Input value={form.stripe_ai_price_id} onChange={set('stripe_ai_price_id')} placeholder="price_…" />
                        </Field>
                    </>
                ) : null}
                {model === 'free' || model === 'included' ? (
                    <Field label="Price">
                        <p className="flex h-9 items-center text-sm">{model === 'free' ? 'Free' : 'Included in the plans'}</p>
                    </Field>
                ) : null}
            </div>
            <div className="flex justify-end">
                <Button size="sm" onClick={save} className="w-full sm:w-auto">
                    Save {plugin.name}
                </Button>
            </div>
        </li>
    );
}
