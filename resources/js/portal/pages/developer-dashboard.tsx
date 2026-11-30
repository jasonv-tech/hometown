import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { BentoSparkline } from '@/components/shared/bento/Sparkline';
import { IconAlertTriangle, IconChartBar, IconCoins, IconKey, IconWallet } from '@/components/icons';
import { languageOf, localeOf, translator, type Translate } from '@/portal/copy/use-copy';
import { ActivityList } from '@/portal/features/developer/activity-list';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { formatCount } from '@/portal/features/developer/format';
import { GoLiveCard, type GoLiveStep } from '@/portal/features/developer/go-live-card';
import { QuickstartCard } from '@/portal/features/developer/quickstart-card';
import { RequestTable } from '@/portal/features/developer/request-table';
import { StatTile } from '@/portal/features/developer/stat-tile';
import type { ActivityItem, PortalBase, RequestRow } from '@/portal/features/developer/types';

/** The developer portal's home: the last 30 days of live traffic, the latest calls and what changed. */

interface Tenant {
    id: string;
    name: string;
    status: string;
    region: string;
    currency: string;
    api_version: string;
}

interface Stats {
    calls: number;
    credits: number;
    balance: number;
    errors: number;
    daily: { day: string; requests: number }[];
}

interface Props extends PortalBase {
    tenant: Tenant | null;
    stats?: Stats;
    recent?: RequestRow[];
    activity?: ActivityItem[];
    host?: string;
    supportEmail: string;
    /** What a live key still needs while the account has none. */
    goLive?: Partial<Record<GoLiveStep, boolean>> | null;
}

function StatusNotice({
    status,
    email,
    t,
}: {
    status: string;
    email: string;
    t: Translate;
}): React.ReactElement | null {
    if (status === 'active') return null;
    return (
        <p
            role="status"
            className="mb-4 rounded-lg border border-border bg-muted/40 px-3 py-2.5 text-sm text-foreground"
        >
            {status === 'pending' ? t('dashboard.pending', { email }) : t('dashboard.suspended', { email })}
        </p>
    );
}

function StatsRow({ stats, t, locale }: { stats: Stats; t: Translate; locale: string }): React.ReactElement {
    return (
        <>
            <div className="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <StatTile label={t('dashboard.calls')} value={formatCount(stats.calls, locale)} icon={IconChartBar} />
                <StatTile label={t('dashboard.credits')} value={formatCount(stats.credits, locale)} icon={IconCoins} />
                <StatTile
                    label={t('dashboard.balance')}
                    value={formatCount(stats.balance, locale)}
                    icon={IconWallet}
                    accent
                />
                <StatTile
                    label={t('dashboard.errors')}
                    value={formatCount(stats.errors, locale)}
                    icon={IconAlertTriangle}
                />
            </div>
            {stats.daily.length > 1 ? (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle className="text-base">{t('dashboard.trend')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <BentoSparkline
                            values={stats.daily.map((d) => d.requests)}
                            width={600}
                            height={56}
                            className="h-14 w-full"
                        />
                    </CardContent>
                </Card>
            ) : null}
        </>
    );
}

function Recent({
    recent,
    host,
    t,
    locale,
}: {
    recent: RequestRow[];
    host: string;
    t: Translate;
    locale: string;
}): React.ReactElement {
    return (
        <Card className="xl:col-span-3">
            <CardHeader>
                <CardTitle className="text-base">{t('dashboard.recent')}</CardTitle>
            </CardHeader>
            <CardContent className="p-0">
                {recent.length === 0 ? (
                    <div className="space-y-4 p-4">
                        <p className="text-sm text-muted-foreground">{t('dashboard.empty')}</p>
                        <QuickstartCard host={host} t={t} />
                    </div>
                ) : (
                    <RequestTable rows={recent} t={t} locale={locale} compact />
                )}
            </CardContent>
        </Card>
    );
}

export default function DeveloperDashboard({
    user,
    tenant,
    stats,
    recent = [],
    activity = [],
    host = '',
    supportEmail,
    goLive = null,
}: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const locale = localeOf(language);

    if (tenant === null || stats === undefined) {
        return (
            <DeveloperPage user={user} t={t} page="developer-dashboard" title={t('dashboard.title')}>
                <EmptyState
                    icon={<IconKey size={22} />}
                    title={t('noAccount.title')}
                    description={t('noAccount.body', { email: supportEmail })}
                />
            </DeveloperPage>
        );
    }

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-dashboard"
            title={t('dashboard.title')}
            subtitle={t('dashboard.subtitle', {
                name: tenant.name,
                region: tenant.region,
                version: tenant.api_version,
            })}
        >
            <StatusNotice status={tenant.status} email={supportEmail} t={t} />
            {goLive === null ? null : <GoLiveCard steps={goLive} t={t} />}
            <StatsRow stats={stats} t={t} locale={locale} />
            <div className="grid gap-6 xl:grid-cols-5 xl:items-start">
                <Recent recent={recent} host={host} t={t} locale={locale} />
                <Card className="xl:col-span-2">
                    <CardHeader>
                        <CardTitle className="text-base">{t('dashboard.activity')}</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <ActivityList items={activity} t={t} locale={locale} />
                    </CardContent>
                </Card>
            </div>
        </DeveloperPage>
    );
}
