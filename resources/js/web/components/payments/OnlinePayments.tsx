import type { ReactElement } from 'react';
import { CreditCard } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { StripeAccount } from './paymentsData';

export function OnlinePaymentsSection({ account }: { account: StripeAccount | null }): ReactElement {
    return (
        <Card className="mt-6 shadow-sm transition-shadow hover:shadow-md">
            <CardHeader>
                <div className="flex items-center gap-2">
                    <CardTitle className="text-base font-semibold">Online card payments</CardTitle>
                    <span className="rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                        Optional
                    </span>
                </div>
                <CardDescription>
                    Your online card payment account is connected. Customers can pay eligible invoices online.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {account ? (
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1">
                            <p className="text-sm text-foreground">
                                Account:{' '}
                                <span className="font-mono text-xs text-muted-foreground">{account.account_id}</span>
                            </p>
                            <div className="flex items-center gap-3 text-xs">
                                <StatusIndicator ok={account.charges_enabled} label="Charges" />
                                <StatusIndicator ok={account.payouts_enabled} label="Payouts" />
                            </div>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <a href="https://dashboard.stripe.com" target="_blank" rel="noopener noreferrer">
                                Open payment dashboard
                            </a>
                        </Button>
                    </div>
                ) : (
                    <div className="flex flex-col items-center gap-4 py-4 text-center">
                        <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-muted text-foreground">
                            <CreditCard className="h-7 w-7" />
                        </div>
                        <div className="max-w-md">
                            <p className="text-sm font-medium text-foreground">Want to accept card payments online?</p>
                            <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                Online card payments are optional and currently controlled by platform settings. You can
                                keep recording cash, check, transfer, or other payments here.
                            </p>
                        </div>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function StatusIndicator({ ok, label }: { ok: boolean; label: string }): ReactElement {
    return (
        <span className="inline-flex items-center gap-1">
            <span className={cn('h-2 w-2 rounded-full', ok ? 'bg-success' : 'bg-warning')} />
            <span className="text-muted-foreground">{label}</span>
        </span>
    );
}
