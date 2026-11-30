import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { Translate } from '@/portal/copy/use-copy';
import { formatCount, formatDay } from './format';

export interface Lot {
    environment: 'live' | 'test';
    kind: string;
    total: number;
    remaining: number;
    expires_at: string | null;
}

const KINDS = ['paid', 'promotional', 'grant'] as const;

/** A lot's kind as the page names it; any other kind reads as granted. */
const kindOf = (kind: string): (typeof KINDS)[number] => KINDS.find((k) => k === kind) ?? 'grant';

/** The account's credit lots that still hold credits, soonest to expire first. */
export function LotsCard({ lots, t, locale }: { lots: Lot[]; t: Translate; locale: string }): React.ReactElement {
    return (
        <Card className="mb-6">
            <CardHeader>
                <CardTitle className="text-base">{t('billing.lots')}</CardTitle>
            </CardHeader>
            <CardContent className="p-0">
                {lots.length === 0 ? (
                    <p className="px-4 pb-4 text-sm text-muted-foreground">{t('billing.noLots')}</p>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b border-border text-left text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                <th className="px-4 py-2.5 font-medium">{t('billing.lot')}</th>
                                <th className="px-4 py-2.5 text-right font-medium">{t('billing.remaining')}</th>
                                <th className="px-4 py-2.5 text-right font-medium">{t('billing.expires')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {lots.map((lot, i) => (
                                <tr key={`${lot.kind}-${String(i)}`} className="border-b border-border last:border-0">
                                    <td className="px-4 py-2.5">
                                        {t(`env.${lot.environment}`)} · {t(`billing.kind.${kindOf(lot.kind)}`)}
                                    </td>
                                    <td className="px-4 py-2.5 text-right tabular-nums">
                                        {t('billing.ofTotal', {
                                            remaining: formatCount(lot.remaining, locale),
                                            total: formatCount(lot.total, locale),
                                        })}
                                    </td>
                                    <td className="px-4 py-2.5 text-right text-muted-foreground">
                                        {lot.expires_at === null
                                            ? t('billing.noExpiry')
                                            : formatDay(lot.expires_at, locale)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </CardContent>
        </Card>
    );
}
