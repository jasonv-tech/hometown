import React from 'react';
import { BadgePercent, CreditCard, FileText, Wallet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { sendJson, usePasswordConfirm } from '@/components/security/usePasswordConfirm';
import { languageOf, translator, type CopyKey } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { JoinProgram } from '@/portal/features/developer/join-program';
import type { PortalBase } from '@/portal/features/developer/types';

interface Payout {
    id: number;
    month: string;
    gross_cents: number;
    amount_cents: number;
    status: string;
    statement: boolean;
}

const usd = (cents: number): string => (cents / 100).toLocaleString('en-US', { style: 'currency', currency: 'USD' });

const TONE: Record<string, string> = {
    paid: 'border-emerald-600/20 bg-emerald-50 text-emerald-800',
    pending: 'border-amber-500/30 bg-amber-50 text-amber-900',
    failed: 'border-red-600/20 bg-red-50 text-red-800',
};

/** The developer's share, the Stripe account they are paid to, and each month's statement. */
export default function DeveloperPayouts({
    user,
    developer,
    connected,
    share_bps,
    payouts,
}: PortalBase & { developer: boolean; connected: boolean; share_bps: number | null; payouts: Payout[] }): React.ReactElement {
    const t = translator(languageOf(user?.language));
    const { run, dialog } = usePasswordConfirm();
    const connect = async (): Promise<void> => {
        const result = await run(() => sendJson('/portal/api/developer/payouts/connect', 'POST', {}));
        if (result?.ok === true && typeof result.data['url'] === 'string') window.location.assign(result.data['url']);
    };
    const kept = share_bps === null ? null : (10000 - share_bps) / 100;

    return (
        <DeveloperPage user={user} t={t} page="developer-payouts" title={t('payouts.title')} subtitle={t('payouts.subtitle')}>
            {dialog}
            {!developer ? (
                <JoinProgram t={t} />
            ) : (
                <div className="space-y-6">
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <Card className="flex flex-row items-center gap-4 p-5">
                            <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-primary/20">
                                <BadgePercent className="h-5 w-5 text-foreground" aria-hidden="true" />
                            </span>
                            <span>
                                <span className="block text-xs text-muted-foreground">{t('payouts.yourShare')}</span>
                                <span className="block text-lg font-semibold">{kept === null ? '…' : t('payouts.yourShareValue', { share: kept.toFixed(0) })}</span>
                            </span>
                        </Card>
                        <Card className="flex flex-row items-center gap-4 p-5">
                            <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-primary/20">
                                <CreditCard className="h-5 w-5 text-foreground" aria-hidden="true" />
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block text-xs text-muted-foreground">{t('payouts.stripe')}</span>
                                <span className="block text-lg font-semibold">{connected ? t('payouts.stripe.ready') : t('payouts.stripe.missing')}</span>
                            </span>
                            {connected ? null : <Button onClick={() => void connect()}>{t('payouts.connect')}</Button>}
                        </Card>
                    </div>
                    {connected ? <p className="text-sm text-muted-foreground">{t('payouts.connected')}</p> : null}
                    <Card>
                        {payouts.length === 0 ? (
                            <div className="flex flex-col items-center px-6 py-14 text-center">
                                <span className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-muted">
                                    <Wallet className="h-6 w-6 text-muted-foreground" aria-hidden="true" />
                                </span>
                                <p className="mt-4 text-sm text-muted-foreground">{t('payouts.empty')}</p>
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead className="border-b border-border text-left text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-5 py-3 font-semibold">{t('payouts.col.month')}</th>
                                            <th className="px-5 py-3 text-right font-semibold">{t('payouts.col.gross')}</th>
                                            <th className="px-5 py-3 text-right font-semibold">{t('payouts.col.paid')}</th>
                                            <th className="px-5 py-3 font-semibold">{t('payouts.col.state')}</th>
                                            <th className="px-5 py-3" />
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {payouts.map((payout) => (
                                            <tr key={payout.id}>
                                                <td className="px-5 py-3.5 font-medium tabular-nums">{payout.month}</td>
                                                <td className="px-5 py-3.5 text-right tabular-nums">{usd(payout.gross_cents)}</td>
                                                <td className="px-5 py-3.5 text-right font-semibold tabular-nums">{usd(payout.amount_cents)}</td>
                                                <td className="px-5 py-3.5">
                                                    <span className={cn('rounded-full border px-2.5 py-1 text-xs font-semibold', TONE[payout.status] ?? 'border-border bg-muted text-muted-foreground')}>
                                                        {t(`payouts.state.${payout.status}` as CopyKey)}
                                                    </span>
                                                </td>
                                                <td className="px-5 py-3.5 text-right">
                                                    {payout.statement && (
                                                        <a className="inline-flex items-center gap-1.5 font-medium hover:underline" href={`/portal/developer/payouts/${String(payout.id)}/statement`}>
                                                            <FileText className="h-4 w-4" aria-hidden="true" />
                                                            {t('payouts.statement')}
                                                        </a>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </Card>
                </div>
            )}
        </DeveloperPage>
    );
}
