import React, { useState } from 'react';
import { CheckCircle2, Info, Monitor, Smartphone } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Card } from '@/components/ui/card';
import { iconOf } from '@/components/shared/pluginIcons';
import type { User } from '@/types/user';
import { PluginActions, PluginState } from './plugin-actions';
import { RateIt, RatingSummary } from './plugin-rating';
import { inUse, priceOf, releaseDate, type PluginCard } from './store-types';

const RETURN: Record<string, { tone: 'ok' | 'info'; text: string }> = {
    done: { tone: 'ok', text: 'Thanks. The add-on turns on as soon as Stripe confirms the payment, usually within a minute.' },
    cancelled: { tone: 'info', text: 'The payment was cancelled. Nothing was charged.' },
};

/** One add-on's page: what it does on the left, and on the right what it costs and the button that turns it on. */
export default function ContractorStorePlugin({
    user,
    plugin,
    checkout,
}: {
    user: User | null;
    plugin: PluginCard;
    checkout: string | null;
}): React.ReactElement {
    const [card, setCard] = useState(plugin);
    const back = checkout === null ? undefined : RETURN[checkout];
    const Icon = iconOf(card.slug);

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage="contractor-store"
            title={card.name}
            subtitle={card.tagline}
            breadcrumbs={[{ label: 'Store', href: '/portal/contractor/store' }, { label: card.name }]}
        >
            <div className="space-y-5">
                {back !== undefined && (
                    <div
                        role="status"
                        className={
                            back.tone === 'ok'
                                ? 'flex items-start gap-3 rounded-xl border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm text-emerald-900'
                                : 'flex items-start gap-3 rounded-xl border border-border bg-muted px-4 py-3 text-sm'
                        }
                    >
                        {back.tone === 'ok' ? (
                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        ) : (
                            <Info className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        )}
                        {back.text}
                    </div>
                )}
                <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_20rem]">
                    <Card className="p-6 sm:p-8">
                        <div className="flex items-start gap-5">
                            <span className="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-primary/20">
                                <Icon className="h-7 w-7 text-foreground" aria-hidden="true" />
                            </span>
                            <div>
                                <p className="text-xs font-semibold tracking-[0.14em] text-muted-foreground uppercase">
                                    {card.category ?? 'Add-on'}
                                </p>
                                <h2 className="mt-1 text-2xl font-semibold tracking-tight">{card.name}</h2>
                                <p className="mt-1 text-sm text-muted-foreground">{card.tagline}</p>
                                <p className="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                    <span>
                                        By <span className="font-semibold text-foreground">{card.developer}</span>
                                    </span>
                                    {releaseDate(card.published_at) === null ? null : <span>Released {releaseDate(card.published_at)}</span>}
                                    <RatingSummary rating={card.rating} />
                                </p>
                            </div>
                        </div>
                        <div className="mt-8 border-t border-border pt-6">
                            <h3 className="text-sm font-semibold">What it does</h3>
                            <p className="mt-2 text-sm leading-7 whitespace-pre-line text-muted-foreground">
                                {card.description_md}
                            </p>
                        </div>
                        {inUse(card) ? (
                            <div className="mt-8 border-t border-border pt-6">
                                <RateIt
                                    card={card}
                                    onRated={(mine, rating) => {
                                        setCard({ ...card, my_rating: mine, rating });
                                    }}
                                />
                            </div>
                        ) : null}
                        <div className="mt-8 grid grid-cols-1 gap-3 border-t border-border pt-6 sm:grid-cols-2">
                            <p className="flex items-center gap-3 text-sm">
                                <Monitor className="h-4 w-4 text-muted-foreground" aria-hidden="true" />
                                Works on the web portal
                            </p>
                            <p className="flex items-center gap-3 text-sm">
                                <Smartphone className="h-4 w-4 text-muted-foreground" aria-hidden="true" />
                                Works in the iPhone and Android app
                            </p>
                        </div>
                    </Card>
                    <Card className="h-fit p-6 lg:sticky lg:top-20">
                        <div className="flex items-center justify-between">
                            <p className="text-sm font-semibold">Price</p>
                            <PluginState card={card} />
                        </div>
                        <p className="mt-3 text-3xl font-semibold tracking-tight tabular-nums">{priceOf(card)}</p>
                        {card.included_credits > 0 && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {card.included_credits.toLocaleString()} credits a month included
                            </p>
                        )}
                        <div className="mt-6">
                            <PluginActions
                                card={card}
                                block
                                onChanged={(installed) => {
                                    setCard({ ...card, installed });
                                }}
                            />
                        </div>
                        <p className="mt-4 text-xs leading-5 text-muted-foreground">
                            {card.pricing_model === 'included'
                                ? 'Part of the plan, with nothing extra to pay. It is on wherever the plan is.'
                                : card.pricing_model === 'free'
                                  ? 'Free, and you can turn it off any time.'
                                  : card.pricing_model === 'one_time'
                                    ? card.sells_ai
                                        ? 'Paid once and yours to keep. Its AI is billed monthly; cancel any time and the AI stays on until the end of the month you paid for.'
                                        : 'Paid once and yours to keep.'
                                    : 'Billed monthly. Cancel any time and it stays on until the end of the month you paid for.'}
                        </p>
                    </Card>
                </div>
            </div>
        </PageShell>
    );
}
