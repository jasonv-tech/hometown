import React, { useState } from 'react';
import { Check, Loader2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { firstError, sendJson, usePasswordConfirm } from '@/components/security/usePasswordConfirm';
import type { PluginCard } from './store-types';
import { money, priceShort } from './store-types';

/** Where an add-on stands for this pro, in one short pill: on, part of the plan, or what it costs. */
export function PluginState({ card, className }: { card: PluginCard; className?: string }): React.ReactElement {
    if (card.installed) {
        return (
            <span
                className={cn(
                    'inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800',
                    className,
                )}
            >
                <span className="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true" />
                On
            </span>
        );
    }

    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full border border-border bg-background px-2.5 py-1 text-xs font-semibold',
                className,
            )}
        >
            {card.included ? 'In your plan' : priceShort(card)}
        </span>
    );
}

/** Turn a plugin on or off, or open Stripe Checkout for one the pro does not have yet, after the password. */
export function PluginActions({
    card,
    onChanged,
    block = false,
}: {
    card: PluginCard;
    onChanged: (installed: boolean) => void;
    /** Full width, for the add-on's own page. */
    block?: boolean;
}): React.ReactElement {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const { run: confirmed, dialog } = usePasswordConfirm();
    const base = `/portal/contractor/api/store/${card.slug}`;

    const run = async (
        request: () => Promise<{ ok: boolean; data: Record<string, unknown> } | null>,
        after: (data: Record<string, unknown>) => void,
    ): Promise<void> => {
        setBusy(true);
        setError(null);
        const result = await request();
        setBusy(false);
        // Null: the pro closed the password dialog, so nothing happened and nothing is wrong.
        if (result === null) return;
        if (result.ok) after(result.data);
        else setError(firstError(result.data));
    };

    const install = () =>
        run(
            () => sendJson(`${base}/install`, 'POST', {}),
            () => {
                onChanged(true);
            },
        );
    const remove = () =>
        run(
            () => sendJson(`${base}/install`, 'DELETE', {}),
            () => {
                onChanged(false);
            },
        );
    // The plugin itself (a subscription, or a purchase paid once), or the AI of a one-time plugin the pro owns.
    const checkout = (what: 'plugin' | 'ai') =>
        run(
            () => confirmed(() => sendJson(`${base}/checkout`, 'POST', { what })),
            (data) => {
                if (typeof data['url'] === 'string') window.location.assign(data['url']);
            },
        );
    const oneTime = card.pricing_model === 'one_time';
    const addAi = oneTime && card.sells_ai && card.ai_on_sale && card.entitled && !card.ai_entitled;

    const width = block ? 'w-full' : '';
    const spinner = busy ? <Loader2 className="animate-spin" aria-hidden="true" /> : null;

    return (
        <div className={cn('flex flex-col gap-2', block ? 'items-stretch' : 'items-start')}>
            {dialog}
            {card.pricing_model === 'included' && !card.included ? (
                <Button asChild variant="outline" className={width}>
                    <a href="/pricing">See plans</a>
                </Button>
            ) : card.included && !card.installed ? (
                <p className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground">
                    <Check className="h-4 w-4 text-emerald-700" aria-hidden="true" />
                    Included in your plan
                </p>
            ) : card.installed ? (
                <Button variant="outline" className={width} disabled={busy} onClick={() => void remove()}>
                    {spinner}
                    Turn off
                </Button>
            ) : card.entitled ? (
                <Button className={width} disabled={busy} onClick={() => void install()}>
                    {spinner}
                    Turn on
                </Button>
            ) : !card.on_sale ? (
                <Button className={width} variant="outline" disabled>
                    Coming soon
                </Button>
            ) : (
                <Button className={width} disabled={busy} onClick={() => void checkout('plugin')}>
                    {spinner}
                    {oneTime ? `Buy for ${money(card.one_time_price_cents, card.currency)}` : 'Subscribe'}
                </Button>
            )}
            {addAi ? (
                <Button variant="outline" className={width} disabled={busy} onClick={() => void checkout('ai')}>
                    Add the AI, {money(card.ai_monthly_price_cents, card.currency)} a month
                </Button>
            ) : null}
            {oneTime && card.ai_entitled ? (
                <p className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground">
                    <Check className="h-4 w-4 text-emerald-700" aria-hidden="true" />
                    AI on, {money(card.ai_monthly_price_cents, card.currency)} a month
                </p>
            ) : null}
            {error !== null && (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
        </div>
    );
}
