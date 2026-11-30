import React from 'react';
import { toast } from 'sonner';
import { SecretDialog } from '@/components/developer/SecretDialog';
import type { Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { AddressesDialog, ChangeKeyDialog, CreateKeyDialog } from './key-dialogs';
import type { KeyList } from './use-key-list';

/** Every dialog of the keys page, wired to its state. */
export function KeyPageDialogs({
    list,
    run,
    t,
    requireAllowlist,
    liveBlocked,
}: {
    list: KeyList;
    run: Run;
    t: Translate;
    requireAllowlist: boolean;
    liveBlocked: string | null;
}): React.ReactElement {
    return (
        <>
            <CreateKeyDialog
                run={run}
                t={t}
                open={list.creating}
                requireAllowlist={requireAllowlist}
                liveBlocked={liveBlocked}
                onClose={() => {
                    list.setCreating(false);
                }}
                onCreated={(key, shown) => {
                    list.replace(key);
                    list.setCreating(false);
                    list.setSecret(shown);
                }}
            />
            <ChangeKeyDialog
                run={run}
                t={t}
                pending={list.pending}
                onClose={() => {
                    list.setPending(null);
                }}
                onDone={(changed, shown) => {
                    list.replace(...changed);
                    list.setPending(null);
                    if (shown === null) toast.success(t('keys.changed'));
                    else list.setSecret(shown);
                }}
            />
            <AddressesDialog
                key={list.editing?.id ?? 'none'}
                run={run}
                t={t}
                target={list.editing}
                onClose={() => {
                    list.setEditing(null);
                }}
                onSaved={(key) => {
                    list.replace(key);
                    list.setEditing(null);
                    toast.success(t('keys.addressesSaved'));
                }}
            />
            <SecretDialog
                secret={list.secret}
                title={t('keys.secretTitle')}
                description={t('keys.secretBody')}
                labels={{ copy: t('secret.copy'), copied: t('secret.copied'), done: t('secret.done') }}
                onClose={() => {
                    list.setSecret(null);
                }}
            />
        </>
    );
}
