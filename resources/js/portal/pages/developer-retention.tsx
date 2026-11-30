import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePasswordConfirm } from '@/components/security/usePasswordConfirm';
import { languageOf, localeOf, translator } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { RecordsCard } from '@/portal/features/developer/records-card';
import type { RecordsSummary } from '@/portal/features/developer/records';
import { DeleteEstimateForm, RetentionForm } from '@/portal/features/developer/retention-forms';
import type { PortalBase } from '@/portal/features/developer/types';

/** What the account keeps and for how long, the erasure of one estimate, and the Records add-on's data. */

interface Props extends PortalBase {
    tenant: { id: string; name: string };
    retentionDays: number;
    maxDays: number;
    records: RecordsSummary | null;
}

export default function DeveloperRetention({
    user,
    tenant,
    retentionDays,
    maxDays,
    records,
}: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const { run, dialog } = usePasswordConfirm();

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-retention"
            title={t('retention.title')}
            subtitle={t('retention.subtitle')}
        >
            <div className="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('retention.bodiesTitle')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <p className="text-sm text-muted-foreground">{t('retention.bodiesBody', { max: maxDays })}</p>
                        <RetentionForm run={run} t={t} initial={retentionDays} maxDays={maxDays} />
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('retention.estimateTitle')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <p className="text-sm text-muted-foreground">{t('retention.estimateBody')}</p>
                        <DeleteEstimateForm run={run} t={t} />
                    </CardContent>
                </Card>
                {records === null ? (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('records.title')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm text-muted-foreground">
                                {t('records.inactive')}{' '}
                                <a
                                    className="font-medium text-foreground underline-offset-4 hover:underline"
                                    href="https://developers.wfskills.com/docs/records"
                                >
                                    {t('records.learn')}
                                </a>
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <RecordsCard
                        run={run}
                        t={t}
                        locale={localeOf(language)}
                        tenantName={tenant.name}
                        initial={records}
                    />
                )}
            </div>
            {dialog}
        </DeveloperPage>
    );
}
