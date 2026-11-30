import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { IconCircle, IconCircleCheck } from '@/components/icons';
import type { CopyKey, Translate } from '@/portal/copy/use-copy';

export type GoLiveStep = 'terms' | 'email' | 'phone' | 'card';

/** Where each requirement is met: the terms in the notice above, the email and phone on the account, the card in Billing. */
const WHERE: Record<GoLiveStep, string | null> = {
    terms: null,
    email: '/verify-email',
    phone: '/portal/account',
    card: '/portal/developer/billing',
};

/** What a live key still needs, one line per requirement, each done or with the place to do it. */
export function GoLiveCard({
    steps,
    t,
}: {
    steps: Partial<Record<GoLiveStep, boolean>>;
    t: Translate;
}): React.ReactElement {
    const order: GoLiveStep[] = ['terms', 'email', 'phone', 'card'];
    const shown = order.filter((step) => steps[step] !== undefined);
    const ready = shown.every((step) => steps[step] === true);

    return (
        <Card className="mb-6">
            <CardHeader>
                <CardTitle className="text-base">{t('goLive.title')}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                <p className="text-sm text-muted-foreground">{t(ready ? 'goLive.ready' : 'goLive.body')}</p>
                <ul className="space-y-2">
                    {shown.map((step) => {
                        const done = steps[step] === true;
                        const where = WHERE[step];
                        return (
                            <li key={step} className="flex items-center gap-2 text-sm">
                                {done ? (
                                    <IconCircleCheck size={18} className="shrink-0 text-foreground" aria-hidden />
                                ) : (
                                    <IconCircle size={18} className="shrink-0 text-muted-foreground" aria-hidden />
                                )}
                                <span className={done ? 'text-muted-foreground' : 'text-foreground'}>
                                    {t(`goLive.step.${step}` as CopyKey)}
                                </span>
                                {done || where === null ? null : (
                                    <a
                                        href={where}
                                        className="ml-auto font-medium text-foreground underline underline-offset-4"
                                    >
                                        {t(`goLive.do.${step}` as CopyKey)}
                                    </a>
                                )}
                                <span className="sr-only">{t(done ? 'goLive.done' : 'goLive.todo')}</span>
                            </li>
                        );
                    })}
                </ul>
            </CardContent>
        </Card>
    );
}
