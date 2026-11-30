import React, { useState } from 'react';
import { ActionDialog } from '@/components/developer/ActionDialog';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import type { Endpoint } from './types';

/** Asks before rotating a signing secret or deleting an endpoint, and says what happens next. */

export interface PendingChange {
    kind: 'rotate' | 'delete';
    endpoint: Endpoint;
}

export function ConfirmEndpointChange({
    run,
    pending,
    onClose,
    onDone,
    t,
}: {
    run: Run;
    t: Translate;
    pending: PendingChange | null;
    onClose: () => void;
    onDone: (kind: PendingChange['kind'], endpoint: Endpoint, secret?: string) => void;
}): React.ReactElement {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const rotating = pending?.kind === 'rotate';

    const submit = async (): Promise<void> => {
        if (!pending) return;
        setBusy(true);
        setError(null);
        const base = `/portal/api/developer/webhooks/${pending.endpoint.id}`;
        const result = await run(() => (rotating ? sendJson(`${base}/rotate`) : sendJson(base, 'DELETE')));
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        if (rotating) onDone('rotate', result.data['endpoint'] as Endpoint, result.data['secret'] as string);
        else onDone('delete', pending.endpoint);
    };

    return (
        <ActionDialog
            open={pending !== null}
            title={t(rotating ? 'webhooks.rotate.title' : 'webhooks.delete.title')}
            description={t(rotating ? 'webhooks.rotate.body' : 'webhooks.delete.body')}
            confirmLabel={t(rotating ? 'webhooks.rotate.confirm' : 'webhooks.delete.confirm')}
            cancelLabel={t('common.cancel')}
            destructive={!rotating}
            busy={busy}
            error={error}
            onConfirm={() => {
                void submit();
            }}
            onClose={onClose}
        >
            <p className="truncate font-mono text-xs text-muted-foreground" title={pending?.endpoint.url}>
                {pending?.endpoint.url}
            </p>
        </ActionDialog>
    );
}
