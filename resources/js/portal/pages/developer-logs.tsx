import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { Input } from '@/components/ui/input';
import { IconLayoutList } from '@/components/icons';
import { languageOf, localeOf, translator, type Translate } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { EnvironmentTabs } from '@/portal/features/developer/environment-tabs';
import { LogDrawer } from '@/portal/features/developer/log-drawer';
import { RequestTable } from '@/portal/features/developer/request-table';
import { Segmented } from '@/portal/features/developer/segmented';
import type { Environment, PortalBase, RequestRow } from '@/portal/features/developer/types';
import { useLogs, type Status } from '@/portal/features/developer/use-logs';

/** Every call by request_id. Bodies are kept for the retention period the account set, up to 30 days. */

interface Props extends PortalBase {
    tenant: { id: string; name: string; retention_days: number };
}

function LogFilters({
    t,
    environment,
    onEnvironment,
    status,
    onStatus,
    onFind,
}: {
    t: Translate;
    environment: Environment;
    onEnvironment: (env: Environment) => void;
    status: Status;
    onStatus: (status: Status) => void;
    onFind: (requestId: string) => void;
}): React.ReactElement {
    const [search, setSearch] = useState('');

    return (
        <div className="mb-4 flex flex-wrap items-center gap-3">
            <EnvironmentTabs value={environment} onChange={onEnvironment} t={t} />
            <Segmented
                label={t('logs.statusFilter')}
                value={status}
                onChange={onStatus}
                options={(['all', 'ok', 'error'] as const).map((s) => ({ value: s, label: t(`logs.status.${s}`) }))}
            />
            <form
                className="flex w-full gap-2 sm:ml-auto sm:w-auto"
                onSubmit={(e) => {
                    e.preventDefault();
                    onFind(search.trim());
                }}
            >
                <Input
                    aria-label={t('logs.search')}
                    placeholder="req_01J…"
                    value={search}
                    onChange={(e) => {
                        setSearch(e.target.value);
                    }}
                    className="h-9 flex-1 font-mono text-xs sm:w-56 sm:flex-none"
                />
                <Button type="submit" variant="outline" className="h-9">
                    {t('logs.find')}
                </Button>
            </form>
        </div>
    );
}

export default function DeveloperLogs({ user, tenant, startIn }: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const [environment, setEnvironment] = useState<Environment>(startIn ?? 'live');
    const [status, setStatus] = useState<Status>('all');
    const [requestId, setRequestId] = useState('');
    const [open, setOpen] = useState<RequestRow | null>(null);
    const { rows, next, error, more } = useLogs(environment, status, requestId);

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-logs"
            title={t('logs.title')}
            subtitle={
                tenant.retention_days === 0
                    ? t('logs.subtitleNone')
                    : t('logs.subtitle', { days: tenant.retention_days })
            }
        >
            <LogFilters
                t={t}
                environment={environment}
                onEnvironment={setEnvironment}
                status={status}
                onStatus={setStatus}
                onFind={setRequestId}
            />
            {error === null ? null : (
                <p role="alert" className="mb-4 text-sm text-destructive">
                    {error}
                </p>
            )}
            <Card>
                <CardContent className="p-0">
                    {rows !== null && rows.length === 0 ? (
                        <EmptyState
                            bare
                            icon={<IconLayoutList size={22} />}
                            title={t('logs.empty.title')}
                            description={t('logs.empty.body')}
                        />
                    ) : (
                        <RequestTable rows={rows ?? []} t={t} locale={localeOf(language)} onOpen={setOpen} />
                    )}
                </CardContent>
            </Card>
            {next === null ? null : (
                <div className="mt-4 flex justify-center">
                    <Button variant="outline" onClick={more}>
                        {t('logs.more')}
                    </Button>
                </div>
            )}
            <LogDrawer
                row={open}
                t={t}
                onClose={() => {
                    setOpen(null);
                }}
            />
        </DeveloperPage>
    );
}
