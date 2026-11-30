import React from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { firstError, sendJson, type Json, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { formatCount, formatDay } from './format';
import type { Purchase } from './purchase';

const STATUSES = ['active', 'trialing', 'past_due', 'incomplete'] as const;

/** A subscription status the page has words for; Stripe's rarer ones read as waiting for payment. */
const statusOf = (status: string): (typeof STATUSES)[number] => STATUSES.find((s) => s === status) ?? 'incomplete';

/** Plans as the catalog names them, mapped to the subscription row each one writes. */
const PLAN_ROW: Record<string, string> = { plan_api_business: 'api_business', addon_records: 'records_addon' };

/** A price in the account's currency, by its code ("MXN 1,620") wherever a bare "$" could be read as another dollar or the peso. */
const money = (cents: number, currency: string, locale: string): string =>
    new Intl.NumberFormat(locale, {
        style: 'currency',
        currency,
        currencyDisplay: currency === 'USD' && locale === 'en-US' ? 'symbol' : 'code',
        maximumFractionDigits: cents % 100 === 0 ? 0 : 2,
    }).format(cents / 100);

/** Goes to a Stripe page the server opened; a refusal is shown as the server worded it. */
export async function openStripe(run: Run, url: string, body: Json = {}): Promise<void> {
    const result = await run(() => sendJson(url, 'POST', body));
    if (result === null) return;
    const target = result.data['url'];
    if (result.ok && typeof target === 'string') {
        window.location.assign(target);
        return;
    }
    toast.error(firstError(result.data));
}

export function Catalog({
    purchase,
    run,
    t,
    locale,
}: {
    purchase: Purchase;
    run: Run;
    t: Translate;
    locale: string;
}): React.ReactElement {
    const blocked = purchase.missing.length > 0;
    const active = new Map(purchase.subscriptions.map((s) => [s.plan, s]));
    return (
        <div className="grid gap-3 sm:grid-cols-3">
            {purchase.packs.map((pack) => (
                <div key={pack.name} className="flex flex-col rounded-lg border border-border p-4">
                    <p className="text-sm text-muted-foreground">
                        {t('purchase.pack', { credits: formatCount(pack.credits, locale) })}
                    </p>
                    <p className="mt-1 text-2xl font-semibold tabular-nums">
                        {money(pack.amount_cents, purchase.currency, locale)}
                    </p>
                    <p className="mt-1 text-xs text-muted-foreground">{t('purchase.packNote')}</p>
                    <Button
                        className="mt-4"
                        size="sm"
                        disabled={blocked}
                        onClick={() =>
                            void openStripe(run, '/portal/api/developer/billing/checkout', { pack: pack.name })
                        }
                    >
                        {t('purchase.buy')}
                    </Button>
                </div>
            ))}
            {purchase.plans.map((plan) => {
                const subscription = active.get(PLAN_ROW[plan.name] ?? '');
                return (
                    <div
                        key={plan.name}
                        className="flex flex-col rounded-lg border border-border p-4 sm:col-span-3 sm:flex-row sm:items-center sm:gap-4"
                    >
                        <div className="flex-1">
                            <p className="font-medium">{t(`purchase.plan.${plan.name}`)}</p>
                            <p className="text-sm text-muted-foreground">
                                {t(`purchase.plan.${plan.name}.body`, {
                                    price: money(plan.amount_cents, purchase.currency, locale),
                                    included: formatCount(plan.included, locale),
                                })}
                            </p>
                        </div>
                        {subscription === undefined ? (
                            <Button
                                className="mt-3 sm:mt-0"
                                size="sm"
                                variant="outline"
                                disabled={blocked}
                                onClick={() =>
                                    void openStripe(run, '/portal/api/developer/billing/checkout', { pack: plan.name })
                                }
                            >
                                {t('purchase.subscribe')}
                            </Button>
                        ) : (
                            <Badge variant="secondary" className="mt-3 self-start sm:mt-0 sm:self-center">
                                {subscription.renews_at === null
                                    ? t(`purchase.status.${statusOf(subscription.status)}`)
                                    : t('purchase.renews', { day: formatDay(subscription.renews_at, locale) })}
                            </Badge>
                        )}
                    </div>
                );
            })}
        </div>
    );
}
