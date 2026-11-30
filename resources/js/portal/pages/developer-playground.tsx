import React, { useState } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { firstError, sendJson } from '@/components/security/usePasswordConfirm';
import { languageOf, localeOf, translator } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { requestBody, type Answer, type Draft, type Region } from '@/portal/features/developer/playground';
import { PlaygroundAnswer } from '@/portal/features/developer/playground-answer';
import { RequestCard } from '@/portal/features/developer/playground-request';
import type { PortalBase } from '@/portal/features/developer/types';

/** Try an estimate with a test key: the same call an integration makes, and the curl that repeats it. */

interface Props extends PortalBase {
    tenant: { id: string; name: string; region: string; locale: string };
    regions: Region[];
    host: string;
}

export default function DeveloperPlayground({ user, tenant, regions, host }: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const [key, setKey] = useState('');
    const [draft, setDraft] = useState<Draft>({
        text: 'sandbox:priced',
        photos: [],
        region: tenant.region,
        locale: tenant.locale,
        mode: 'sync',
    });
    const [answer, setAnswer] = useState<{ seq: number; answer: Answer } | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const send = async (): Promise<void> => {
        setBusy(true);
        setError(null);
        const result = await sendJson('/portal/api/developer/playground', 'POST', {
            method: 'POST',
            path: 'v1/estimates',
            key: key.trim(),
            body: requestBody(draft),
        });
        setBusy(false);
        if (result.ok) setAnswer({ seq: (answer?.seq ?? 0) + 1, answer: result.data as unknown as Answer });
        else setError(firstError(result.data));
    };

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-playground"
            title={t('playground.title')}
            subtitle={t('playground.subtitle')}
        >
            <div className="grid gap-6 xl:grid-cols-2">
                <RequestCard
                    t={t}
                    host={host}
                    regions={regions}
                    draft={draft}
                    onDraft={setDraft}
                    keyText={key}
                    onKey={setKey}
                    busy={busy}
                    error={error}
                    onSend={() => void send()}
                />
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('playground.answer')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {answer === null ? (
                            <p className="text-sm text-muted-foreground">{t('playground.waiting')}</p>
                        ) : (
                            <PlaygroundAnswer
                                key={answer.seq}
                                answer={answer.answer}
                                t={t}
                                locale={localeOf(language)}
                            />
                        )}
                    </CardContent>
                </Card>
            </div>
        </DeveloperPage>
    );
}
