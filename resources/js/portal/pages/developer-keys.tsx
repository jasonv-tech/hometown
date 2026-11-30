import React from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { IconKey, IconPlus } from '@/components/icons';
import { usePasswordConfirm } from '@/components/security/usePasswordConfirm';
import { languageOf, localeOf, translator } from '@/portal/copy/use-copy';
import { AutoPauseCard, type AutoPause } from '@/portal/features/developer/auto-pause-card';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { KeyPageDialogs } from '@/portal/features/developer/key-page-dialogs';
import { KeyTable } from '@/portal/features/developer/key-table';
import type { Key } from '@/portal/features/developer/keys';
import type { PortalBase } from '@/portal/features/developer/types';
import { useKeyList } from '@/portal/features/developer/use-key-list';

/** The account's keys. Every change asks for the password when it was not confirmed in the last ten minutes. */

interface Props extends PortalBase {
    tenant: { id: string; name: string; status: string };
    keys: Key[];
    requireAllowlist: boolean;
    liveBlocked: string | null;
    autoPause: AutoPause;
}

export default function DeveloperKeys({
    user,
    tenant,
    keys,
    requireAllowlist,
    liveBlocked,
    autoPause,
}: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const list = useKeyList(keys);
    const { run, dialog } = usePasswordConfirm();
    const create = (
        <Button
            onClick={() => {
                list.setCreating(true);
            }}
            disabled={tenant.status !== 'active'}
        >
            <IconPlus className="mr-1 h-4 w-4" /> {t('keys.new')}
        </Button>
    );

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-keys"
            title={t('keys.title')}
            subtitle={t('keys.subtitle')}
            actions={list.keys.length === 0 ? undefined : create}
        >
            <Card>
                <CardContent className="p-0">
                    {list.keys.length === 0 ? (
                        <EmptyState
                            bare
                            icon={<IconKey size={22} />}
                            title={t('keys.empty.title')}
                            description={t('keys.empty.body')}
                            action={create}
                        />
                    ) : (
                        <KeyTable
                            keys={list.keys}
                            t={t}
                            locale={localeOf(language)}
                            onChange={(key, change) => {
                                list.setPending({ key, change });
                            }}
                            onAddresses={list.setEditing}
                        />
                    )}
                </CardContent>
            </Card>
            <AutoPauseCard initial={autoPause} run={run} t={t} />
            <KeyPageDialogs list={list} run={run} t={t} requireAllowlist={requireAllowlist} liveBlocked={liveBlocked} />
            {dialog}
        </DeveloperPage>
    );
}
