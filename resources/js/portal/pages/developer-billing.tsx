import React from 'react';
import { IconCoins, IconWallet } from '@/components/icons';
import { usePasswordConfirm } from '@/components/security/usePasswordConfirm';
import { languageOf, localeOf, translator } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { formatCount } from '@/portal/features/developer/format';
import { LotsCard, type Lot } from '@/portal/features/developer/lots-card';
import type { Purchase } from '@/portal/features/developer/purchase';
import { PurchaseCard } from '@/portal/features/developer/purchase-card';
import { RatesCard } from '@/portal/features/developer/rates-card';
import { StatTile } from '@/portal/features/developer/stat-tile';
import type { TaskRate } from '@/portal/features/developer/task-rates';
import type { PortalBase } from '@/portal/features/developer/types';

/** Buying credits, credits by lot with their expiry, and the account's own rates and hours for the tasks it prices. */

interface Props extends PortalBase {
    tenant: { id: string; name: string; currency: string; locale: string; hourly_rate: number | null };
    balance: { live: number };
    /** Test keys spend no credits; they share a daily allowance instead. */
    testToday: { used: number; cap: number };
    lots: Lot[];
    taskRates: TaskRate[];
    cap: number;
    purchase: Purchase;
}

export default function DeveloperBilling({
    user,
    tenant,
    balance,
    testToday,
    lots,
    taskRates,
    cap,
    purchase,
}: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const locale = localeOf(language);
    const { run, dialog } = usePasswordConfirm();

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-billing"
            title={t('billing.title')}
            subtitle={t('billing.subtitle')}
        >
            <div className="mb-6 grid grid-cols-2 gap-4">
                <StatTile
                    label={t('billing.balanceLive')}
                    value={formatCount(balance.live, locale)}
                    icon={IconWallet}
                    accent
                />
                <StatTile
                    label={t('billing.testToday')}
                    value={t('billing.testTodayValue', {
                        used: formatCount(testToday.used, locale),
                        cap: formatCount(testToday.cap, locale),
                    })}
                    icon={IconCoins}
                />
            </div>
            <PurchaseCard initial={purchase} run={run} t={t} locale={locale} />
            <LotsCard lots={lots} t={t} locale={locale} />
            <RatesCard
                run={run}
                t={t}
                money={{ currency: tenant.currency, locale }}
                initial={taskRates}
                cap={cap}
                accountRate={tenant.hourly_rate}
            />
            {dialog}
        </DeveloperPage>
    );
}
