import React from 'react';
import { toast } from 'sonner';
import { SecretDialog } from '@/components/developer/SecretDialog';
import type { Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { ConfirmEndpointChange, type PendingChange } from './confirm-endpoint-change';
import { EndpointForm } from './endpoint-form';
import { EventDrawer } from './event-drawer';
import type { Endpoint, Environment, EventRow } from './types';

/** The dialogs and the drawer of the webhooks page, and what each does to the page's lists when it closes. */

export interface DialogsProps {
    run: Run;
    t: Translate;
    locale: string;
    endpointUrls: Record<string, string>;
    environment: Environment;
    eventTypes: string[];
    editing: Endpoint | 'new' | null;
    confirming: PendingChange | null;
    opened: string | null;
    secret: string | null;
    replace: (endpoint: Endpoint) => void;
    set: {
        editing: (value: Endpoint | 'new' | null) => void;
        confirming: (value: PendingChange | null) => void;
        opened: (value: string | null) => void;
        secret: (value: string | null) => void;
        endpoints: React.Dispatch<React.SetStateAction<Endpoint[]>>;
        events: React.Dispatch<React.SetStateAction<EventRow[]>>;
    };
}

export function Dialogs({
    endpointUrls,
    run,
    t,
    locale,
    environment,
    eventTypes,
    editing,
    confirming,
    opened,
    secret,
    replace,
    set,
}: DialogsProps): React.ReactElement {
    return (
        <>
            <EndpointForm
                run={run}
                t={t}
                editing={editing}
                environment={environment}
                eventTypes={eventTypes}
                onClose={() => {
                    set.editing(null);
                }}
                onSaved={(endpoint, shown) => {
                    replace(endpoint);
                    set.editing(null);
                    if (shown) set.secret(shown);
                    else toast.success(t('webhooks.toast.saved'));
                }}
            />
            <ConfirmEndpointChange
                run={run}
                t={t}
                pending={confirming}
                onClose={() => {
                    set.confirming(null);
                }}
                onDone={(kind, endpoint, shown) => {
                    set.confirming(null);
                    if (kind === 'rotate') {
                        replace(endpoint);
                        set.secret(shown ?? null);
                        return;
                    }
                    set.endpoints((list) => list.filter((e) => e.id !== endpoint.id));
                    toast.success(t('webhooks.toast.deleted'));
                }}
            />
            <EventDrawer
                run={run}
                t={t}
                locale={locale}
                endpointUrls={endpointUrls}
                eventId={opened}
                onClose={() => {
                    set.opened(null);
                }}
                onRedelivered={(row) => {
                    set.events((list) => list.map((e) => (e.id === row.id ? row : e)));
                }}
            />
            <SecretDialog
                secret={secret}
                title={t('webhooks.secret.title')}
                description={t('webhooks.secret.body')}
                labels={{ copy: t('secret.copy'), copied: t('secret.copied'), done: t('secret.done') }}
                onClose={() => {
                    set.secret(null);
                }}
            />
        </>
    );
}
