import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { IconWebhook } from '@/components/icons';
import type { Translate } from '@/portal/copy/use-copy';
import { EndpointList, type EndpointActions } from './endpoint-list';
import { EventList } from './event-list';
import { counted, type Endpoint, type Environment, type EventRow } from './types';

/** The parts of the webhooks page: the environment switch, the two cards and the note on the sender. */

const GUIDE = 'https://developers.wfskills.com/docs/webhooks';

export function SenderNote({ egressIp, t }: { egressIp: string; t: Translate }): React.ReactElement {
    return (
        <p className="text-sm text-muted-foreground">
            {egressIp ? (
                <>
                    {t('webhooks.sender.before')}{' '}
                    <code className="rounded bg-muted px-1.5 py-0.5 text-xs text-foreground">{egressIp}</code>
                    {t('webhooks.sender.after')}{' '}
                </>
            ) : null}
            {t('webhooks.sender.verify')}{' '}
            <a
                className="rounded-sm font-medium text-foreground underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                href={GUIDE}
            >
                {t('webhooks.sender.guide')}
            </a>
            .
        </p>
    );
}

export function EndpointsCard({
    shown,
    environment,
    maxEndpoints,
    add,
    actions,
    t,
}: {
    shown: Endpoint[];
    environment: Environment;
    maxEndpoints: number;
    add: React.ReactElement;
    actions: EndpointActions;
    t: Translate;
}): React.ReactElement {
    const activeCount = shown.filter((e) => e.status === 'active').length;
    const total = counted(t, shown.length, 'webhooks.endpoints.count.one', 'webhooks.endpoints.count.many');
    const active = counted(t, activeCount, 'webhooks.endpoints.active.one', 'webhooks.endpoints.active.many');
    const empty = environment === 'test' ? 'webhooks.endpoints.empty.test' : 'webhooks.endpoints.empty.live';

    return (
        <Card className="mb-6">
            <CardHeader className="flex flex-row items-baseline justify-between gap-4">
                <CardTitle className="text-base">{t('webhooks.endpoints.title')}</CardTitle>
                {shown.length === 0 ? null : (
                    <span
                        className="text-xs text-muted-foreground tabular-nums"
                        title={t('webhooks.endpoints.limit', { max: maxEndpoints })}
                    >
                        {total} · {active}
                    </span>
                )}
            </CardHeader>
            <CardContent className={shown.length === 0 ? 'px-4 pb-4' : 'p-0'}>
                {shown.length === 0 ? (
                    <EmptyState
                        bare
                        icon={<IconWebhook size={22} />}
                        title={t('webhooks.endpoints.empty.title')}
                        description={t(empty)}
                        action={add}
                    />
                ) : (
                    <EndpointList endpoints={shown} actions={actions} t={t} />
                )}
            </CardContent>
        </Card>
    );
}

export function EventsCard({
    shown,
    environment,
    onOpen,
    t,
    locale,
}: {
    shown: EventRow[];
    environment: Environment;
    onOpen: (id: string) => void;
    t: Translate;
    locale: string;
}): React.ReactElement {
    return (
        <Card className="mb-6">
            <CardHeader>
                <CardTitle className="text-base">{t('webhooks.events.title')}</CardTitle>
            </CardHeader>
            <CardContent className="p-0">
                {shown.length === 0 ? (
                    <p className="px-4 pb-6 text-sm text-muted-foreground">
                        {t(environment === 'test' ? 'webhooks.events.empty.test' : 'webhooks.events.empty.live')}
                    </p>
                ) : (
                    <EventList events={shown} onOpen={onOpen} t={t} locale={locale} />
                )}
            </CardContent>
        </Card>
    );
}
