import React, { useState } from 'react';
import { FlaskConical } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { sendJson, usePasswordConfirm } from '@/components/security/usePasswordConfirm';
import { languageOf, translator } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { JoinProgram } from '@/portal/features/developer/join-program';
import type { PortalBase } from '@/portal/features/developer/types';
import { CopyButton } from '@/portal/features/business-api/developer-parts';

/** The developer's test business: made once with its test key, renewed for 90 days with a click. */
export default function DeveloperSandbox({ user, developer, sandbox }: PortalBase & { developer: boolean; sandbox: { expires_on: string | null } | null }): React.ReactElement {
    const t = translator(languageOf(user?.language));
    const { run, dialog } = usePasswordConfirm();
    const [expires, setExpires] = useState(sandbox?.expires_on ?? null);
    const [secret, setSecret] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const provision = async (): Promise<void> => {
        setBusy(true);
        const result = await run(() => sendJson('/portal/api/developer/sandbox', 'POST', {}));
        setBusy(false);
        if (result?.ok !== true) return;
        const expiresOn = result.data['expires_on'];
        setExpires(typeof expiresOn === 'string' ? expiresOn : '');
        if (typeof result.data['secret'] === 'string') setSecret(result.data['secret']);
    };

    return (
        <DeveloperPage user={user} t={t} page="developer-sandbox" title={t('sandbox.title')} subtitle={t('sandbox.subtitle')}>
            {dialog}
            {!developer ? (
                <JoinProgram t={t} />
            ) : (
                <div className="space-y-4">
                    <Card className="p-6">
                        <div className="flex flex-wrap items-start gap-5">
                            <span className="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/20">
                                <FlaskConical className="h-6 w-6 text-foreground" aria-hidden="true" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-3">
                                    <h2 className="text-lg font-semibold">{t('sandbox.title')}</h2>
                                    <span
                                        className={cn(
                                            'rounded-full border px-2.5 py-1 text-xs font-semibold',
                                            expires === null ? 'border-border bg-muted text-muted-foreground' : 'border-emerald-600/20 bg-emerald-50 text-emerald-800',
                                        )}
                                    >
                                        {expires === null ? t('sandbox.state.none') : t('sandbox.state.live')}
                                    </span>
                                </div>
                                <p className="mt-2 max-w-xl text-sm leading-6 text-muted-foreground">{t('sandbox.what')}</p>
                                {expires !== null && <p className="mt-2 text-sm font-medium">{t('sandbox.expires', { date: expires })}</p>}
                            </div>
                            <Button disabled={busy} onClick={() => void provision()}>
                                {expires === null ? t('sandbox.make') : t('sandbox.renew')}
                            </Button>
                        </div>
                    </Card>
                    {secret !== null && (
                        <div role="status" className="rounded-2xl border border-amber-500/30 bg-amber-50 p-5">
                            <p className="text-sm font-semibold text-amber-900">{t('sandbox.key')}</p>
                            <div className="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
                                <code className="block flex-1 rounded-lg border border-amber-500/30 bg-white px-3 py-2.5 font-mono text-sm break-all">{secret}</code>
                                <CopyButton text={secret} />
                            </div>
                        </div>
                    )}
                </div>
            )}
        </DeveloperPage>
    );
}
