import React, { useState } from 'react';
import { toast } from 'sonner';
import { languageOf, localeOf, translator, type Translate } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { EnvironmentTabs } from '@/portal/features/developer/environment-tabs';
import { NoApiAccess } from '@/components/developer/NoApiAccess';
import { Button } from '@/components/ui/button';
import { IconPlus, IconWebhook } from '@/components/icons';
import {
    firstError,
    sendJson,
    usePasswordConfirm,
    type JsonResult,
    type Run,
} from '@/components/security/usePasswordConfirm';
import { EndpointsCard, EventsCard, SenderNote } from '@/portal/features/developer/webhooks/cards';
import type { PendingChange } from '@/portal/features/developer/webhooks/confirm-endpoint-change';
import { Dialogs } from '@/portal/features/developer/webhooks/dialogs';
import type { EndpointActions } from '@/portal/features/developer/webhooks/endpoint-list';
import type { Endpoint, Environment, EventRow, WebhooksPageProps } from '@/portal/features/developer/webhooks/types';

/**
 * The webhooks of an Estimate API tenant: endpoints of the live and test environments, the events of the
 * last 30 days with each delivery attempt, a test event, rotation and redelivery. Every change asks for
 * the password when it was not confirmed in the last ten minutes.
 */

/** The calls the endpoint menu makes; each one asks for the password first when it needs to. */
function endpointActions(
    run: Run,
    t: Translate,
    lists: { replace: (endpoint: Endpoint) => void; addEvent: (event: EventRow) => void },
    open: { edit: (e: Endpoint) => void; confirm: (change: PendingChange) => void },
): EndpointActions {
    const act = async (request: () => Promise<JsonResult>, done: (result: JsonResult) => void): Promise<void> => {
        const result = await run(request);
        if (result === null) return;
        if (result.ok) done(result);
        else toast.error(firstError(result.data));
    };

    return {
        test: (e) => {
            void act(
                () => sendJson(`/portal/api/developer/webhooks/${e.id}/test`),
                (result) => {
                    lists.addEvent(result.data['event'] as EventRow);
                    toast.success(t('webhooks.toast.testSent'));
                },
            );
        },
        toggle: (e) => {
            const status = e.status === 'active' ? 'disabled' : 'active';
            void act(
                () => sendJson(`/portal/api/developer/webhooks/${e.id}`, 'PATCH', { status }),
                (result) => {
                    lists.replace(result.data['endpoint'] as Endpoint);
                    toast.success(t(status === 'active' ? 'webhooks.toast.enabled' : 'webhooks.toast.disabled'));
                },
            );
        },
        edit: open.edit,
        rotate: (e) => {
            open.confirm({ kind: 'rotate', endpoint: e });
        },
        remove: (e) => {
            open.confirm({ kind: 'delete', endpoint: e });
        },
    };
}

/** The page's state: what is shown, what is open, and the lists the server's answers change. */
function useWebhooksPage(props: WebhooksPageProps, t: Translate) {
    // Where the endpoints are; with none yet, where the account works (test until it has a live key).
    const [environment, setEnvironment] = useState<Environment>(() => {
        if (props.endpoints.some((e) => e.environment === 'live')) return 'live';
        if (props.endpoints.some((e) => e.environment === 'test')) return 'test';
        return props.startIn ?? 'live';
    });
    const [endpoints, setEndpoints] = useState<Endpoint[]>(props.endpoints);
    const [events, setEvents] = useState<EventRow[]>(props.events);
    const [editing, setEditing] = useState<Endpoint | 'new' | null>(null);
    const [confirming, setConfirming] = useState<PendingChange | null>(null);
    const [secret, setSecret] = useState<string | null>(null);
    const [opened, setOpened] = useState<string | null>(null);
    const { run, dialog } = usePasswordConfirm();

    const replace = (changed: Endpoint): void => {
        setEndpoints((list) =>
            list.some((e) => e.id === changed.id)
                ? list.map((e) => (e.id === changed.id ? changed : e))
                : [changed, ...list],
        );
    };
    const addEvent = (event: EventRow): void => {
        setEvents((list) => [event, ...list]);
    };

    return {
        environment,
        setEnvironment,
        shownEndpoints: endpoints.filter((e) => e.environment === environment),
        shownEvents: events.filter((e) => e.environment === environment),
        dialog,
        actions: endpointActions(run, t, { replace, addEvent }, { edit: setEditing, confirm: setConfirming }),
        startNew: () => {
            setEditing('new');
        },
        dialogs: {
            run,
            endpointUrls: Object.fromEntries(endpoints.map((e) => [e.id, e.url])),
            editing,
            confirming,
            opened,
            secret,
            replace,
            set: {
                editing: setEditing,
                confirming: setConfirming,
                opened: setOpened,
                secret: setSecret,
                endpoints: setEndpoints,
                events: setEvents,
            },
        },
        open: setOpened,
    };
}

export default function DeveloperWebhooks(props: WebhooksPageProps): React.ReactElement {
    const { user, tenant, eventTypes, egressIp, maxEndpoints, supportEmail } = props;
    const language = languageOf(user?.language);
    const t = translator(language);
    const locale = localeOf(language);
    const page = useWebhooksPage(props, t);

    if (!tenant) {
        return (
            <NoApiAccess
                user={user}
                page="developer-webhooks"
                title={t('webhooks.title')}
                icon={<IconWebhook size={22} />}
                supportEmail={supportEmail}
            />
        );
    }

    const full = page.shownEndpoints.filter((e) => e.status === 'active').length >= maxEndpoints;
    const add = (
        <Button onClick={page.startNew} disabled={tenant.status !== 'active' || full}>
            <IconPlus className="mr-1 h-4 w-4" /> {t('webhooks.add')}
        </Button>
    );

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-webhooks"
            title={t('webhooks.title')}
            subtitle={
                <>
                    {t('webhooks.subtitle.before')} <span className="whitespace-nowrap">Hometown-Signature</span>
                    {t('webhooks.subtitle.after')}
                </>
            }
            actions={page.shownEndpoints.length === 0 ? undefined : add}
        >
            <div className="mb-4">
                <EnvironmentTabs value={page.environment} onChange={page.setEnvironment} t={t} />
            </div>
            <EndpointsCard
                shown={page.shownEndpoints}
                environment={page.environment}
                maxEndpoints={maxEndpoints}
                add={add}
                actions={page.actions}
                t={t}
            />
            <EventsCard
                shown={page.shownEvents}
                environment={page.environment}
                onOpen={page.open}
                t={t}
                locale={locale}
            />
            <SenderNote egressIp={egressIp} t={t} />
            <Dialogs {...page.dialogs} environment={page.environment} eventTypes={eventTypes} t={t} locale={locale} />
            {page.dialog}
        </DeveloperPage>
    );
}
