import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { ChartCard } from '@/components/ui/ChartCard';
import { IconChartBar, IconDownload } from '@/components/icons';
import type { Json } from '@/components/security/usePasswordConfirm';
import { languageOf, localeOf, translator } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { EnvironmentTabs } from '@/portal/features/developer/environment-tabs';
import type { Environment, PortalBase } from '@/portal/features/developer/types';
import { chartOption, totalsByKey, type UsageRow } from '@/portal/features/developer/usage';
import { KeyTotalsCard, RangeFields, type Range } from '@/portal/features/developer/usage-parts';
import { useJson } from '@/portal/features/developer/use-json';

/** Calls per day and route, and per key, for a range of up to 90 days, with a CSV of the same rows. */

interface Props extends PortalBase {
    from: string;
    to: string;
    maxDays: number;
}

const readRows = (body: Json): UsageRow[] => (Array.isArray(body['rows']) ? (body['rows'] as UsageRow[]) : []);

export default function DeveloperUsage({ user, from, to, maxDays, startIn }: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const [environment, setEnvironment] = useState<Environment>(startIn ?? 'live');
    const [range, setRange] = useState<Range>({ from, to });
    const query = new URLSearchParams({ environment, ...range }).toString();
    const { data: rows, error, loading } = useJson(`/portal/api/developer/usage?${query}`, readRows);

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-usage"
            title={t('usage.title')}
            subtitle={t('usage.subtitle', { days: maxDays })}
            actions={
                <Button variant="outline" asChild>
                    <a href={`/portal/api/developer/usage/export?${query}`}>
                        <IconDownload className="mr-1 h-4 w-4" /> {t('usage.export')}
                    </a>
                </Button>
            }
        >
            <div className="mb-4 flex flex-wrap items-center gap-3">
                <EnvironmentTabs value={environment} onChange={setEnvironment} t={t} />
                <RangeFields range={range} onChange={setRange} t={t} />
            </div>
            {error === null ? null : (
                <p
                    role="alert"
                    className="mb-4 rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2.5 text-sm text-destructive"
                >
                    {error}
                </p>
            )}
            <ChartCard
                title={t('usage.chart')}
                option={rows === null ? null : chartOption(rows, range.from, range.to, localeOf(language))}
                loading={loading}
                empty={rows !== null && rows.length === 0}
                emptyIcon={<IconChartBar className="h-8 w-8" />}
                emptyTitle={t('usage.empty')}
                emptyMessage={t('usage.emptyBody')}
                height={280}
                className="mb-6"
            />
            {rows === null || rows.length === 0 ? null : (
                <KeyTotalsCard keys={totalsByKey(rows)} t={t} locale={localeOf(language)} />
            )}
        </DeveloperPage>
    );
}
