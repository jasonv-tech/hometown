import React, { useState } from 'react';
import type { LucideIcon } from 'lucide-react';
import { Activity, ExternalLink, KeyRound, Terminal } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { sendJson, usePasswordConfirm } from '@/components/security/usePasswordConfirm';
import type { User } from '@/types/user';
import type { BusinessKey, ConnectedApp } from './developer-parts';
import { ConnectedApps, CopyButton, KeyList, NewKeyForm, SecretOnce } from './developer-parts';

const DOCS = 'https://developers.wfskills.com';

/** A figure at the top of the page, with the mark of what it counts. */
function Figure({ icon: Icon, label, value, action }: { icon: LucideIcon; label: string; value: React.ReactNode; action?: React.ReactNode }): React.ReactElement {
    return (
        <Card className="flex flex-row items-center gap-4 p-4">
            <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/20">
                <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
            </span>
            <span className="min-w-0 flex-1">
                <span className="block truncate text-base font-semibold tabular-nums">{value}</span>
                <span className="block text-xs text-muted-foreground">{label}</span>
            </span>
            {action}
        </Card>
    );
}

/** How a key is used, as the first call a developer would make. */
function FirstCall({ base }: { base: string }): React.ReactElement {
    const sample = `curl ${base}/customers \\\n  -H "Authorization: Bearer $HOMETOWN_API_KEY"`;
    return (
        <Card className="h-fit">
            <div className="flex items-center justify-between gap-3 border-b border-border px-5 py-4">
                <h2 className="flex items-center gap-2 text-base font-semibold">
                    <Terminal className="h-4 w-4" aria-hidden="true" />
                    Your first call
                </h2>
                <CopyButton text={sample} />
            </div>
            <pre className="overflow-x-auto bg-zinc-950 px-5 py-4 font-mono text-[13px] leading-6 text-zinc-100">
                <code>{sample}</code>
            </pre>
            <div className="space-y-3 px-5 py-4 text-sm text-muted-foreground">
                <p>Put the key you make here in <code className="rounded bg-muted px-1 py-0.5 font-mono text-xs text-foreground">HOMETOWN_API_KEY</code>. Every answer is JSON, and a key only reaches the modules you chose for it.</p>
                <a href={DOCS} className="inline-flex items-center gap-1.5 font-semibold text-foreground hover:underline">
                    Read the API reference
                    <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                </a>
            </div>
        </Card>
    );
}

/** The pro's Business API keys, each reaching only the modules it was made for, and the apps they connected. */
export default function ContractorDeveloper({
    user,
    keys,
    calls7d,
    apiHost,
    apps,
}: {
    user: User | null;
    keys: BusinessKey[];
    scopes: string[];
    calls7d: number;
    apiHost: string;
    apps: ConnectedApp[];
}): React.ReactElement {
    const { run, dialog } = usePasswordConfirm();
    const [list, setList] = useState(keys);
    const [secret, setSecret] = useState<string | null>(null);
    const base = `https://${apiHost}/v1`;
    const active = list.filter((k) => k.revoked_at === null).length;

    const revoke = async (key: BusinessKey): Promise<void> => {
        const result = await run(() => sendJson(`/portal/contractor/api/developer/keys/${key.id}/revoke`, 'POST', {}));
        if (result?.ok === true) setList(list.map((k) => (k.id === key.id ? (result.data['key'] as BusinessKey) : k)));
    };

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage="contractor-developer"
            title="Developer"
            subtitle="Connect your own tools to your business with a key that reaches only what you choose."
            actions={
                <Button asChild variant="outline">
                    <a href={DOCS}>
                        API reference
                        <ExternalLink aria-hidden="true" />
                    </a>
                </Button>
            }
        >
            {dialog}
            <div className="space-y-6">
                <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <Figure icon={Terminal} label="Your API address" value={<code className="font-mono text-sm">{base}</code>} action={<CopyButton text={base} />} />
                    <Figure icon={Activity} label="Calls in the last 7 days" value={calls7d.toLocaleString()} />
                    <Figure icon={KeyRound} label="Active keys" value={active} />
                </div>

                {secret !== null ? <SecretOnce secret={secret} /> : null}

                <div className="grid grid-cols-1 gap-6 xl:grid-cols-[1.35fr_1fr]">
                    <Card>
                        <div className="border-b border-border px-5 py-4">
                            <h2 className="text-base font-semibold">Make a key</h2>
                            <p className="text-sm text-muted-foreground">One key per tool, so you can revoke one without touching the rest.</p>
                        </div>
                        <div className="p-5">
                            <NewKeyForm
                                run={run}
                                onMade={(key, made) => {
                                    setSecret(made);
                                    setList([key, ...list]);
                                }}
                            />
                        </div>
                    </Card>
                    <FirstCall base={base} />
                </div>

                <Card>
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-base font-semibold">Your keys</h2>
                        <p className="text-sm text-muted-foreground">What each one reaches and when it was last used.</p>
                    </div>
                    <KeyList keys={list} onRevoke={revoke} />
                </Card>

                <ConnectedApps apps={apps} />
            </div>
        </PageShell>
    );
}
