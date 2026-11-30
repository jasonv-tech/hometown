import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { AppWindow } from 'lucide-react';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendJson, usePasswordConfirm, type Run } from '@/components/security/usePasswordConfirm';
import { languageOf, translator } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import type { PortalBase } from '@/portal/features/developer/types';
import { CopyButton } from '@/portal/features/business-api/developer-parts';
import { cn } from '@/lib/utils';

type Translate = ReturnType<typeof translator>;

interface App {
    id: string;
    name: string;
    redirect_uris: string[];
    scopes: string[];
    optional_scopes: string[];
    installs: number;
    revoked: boolean;
}

interface Props extends PortalBase {
    apps: App[];
    scopes: string[];
}

const MODULE_OF: Record<string, string> = {
    customers: 'Customers',
    jobs: 'Jobs',
    estimates: 'Estimates and invoices',
    schedule: 'Calendar',
    messages: 'Messages',
    reviews: 'Reviews',
    social: 'Profile and social',
};

type Need = 'off' | 'required' | 'optional';

/** Each scope with one choice: not used, required when a pro connects, or optional for the pro to decline. */
function ScopeMatrix({
    scopes,
    needed,
    optional,
    onChange,
    t,
}: {
    scopes: string[];
    needed: string[];
    optional: string[];
    onChange: (needed: string[], optional: string[]) => void;
    t: Translate;
}): React.ReactElement {
    const needOf = (scope: string): Need => (needed.includes(scope) ? 'required' : optional.includes(scope) ? 'optional' : 'off');
    const set = (scope: string, need: Need): void => {
        const without = (list: string[]): string[] => list.filter((s) => s !== scope);
        onChange(need === 'required' ? [...without(needed), scope] : without(needed), need === 'optional' ? [...without(optional), scope] : without(optional));
    };
    const groups = [...new Set(scopes.map((s) => s.split(':')[0] ?? s))];

    return (
        <fieldset>
            <legend className="text-sm font-medium">{t('apps.scopes')}</legend>
            <p className="mt-1 text-xs text-muted-foreground">{t('apps.scopesHelp')}</p>
            <div className="mt-3 divide-y divide-border overflow-hidden rounded-xl border border-border">
                {groups.map((group) => (
                    <div key={group} className="grid grid-cols-1 gap-2 px-4 py-3 sm:grid-cols-[10rem_1fr] sm:items-center">
                        <p className="text-sm font-medium">{MODULE_OF[group] ?? group}</p>
                        <div className="space-y-2">
                            {scopes
                                .filter((scope) => scope.startsWith(`${group}:`))
                                .map((scope) => (
                                    <div key={scope} className="flex flex-wrap items-center justify-between gap-2">
                                        <code className="font-mono text-xs text-muted-foreground">{scope}</code>
                                        <div className="inline-flex rounded-lg border border-border bg-muted p-0.5" role="radiogroup" aria-label={scope}>
                                            {(['off', 'required', 'optional'] as const).map((need) => (
                                                <button
                                                    key={need}
                                                    type="button"
                                                    role="radio"
                                                    aria-checked={needOf(scope) === need}
                                                    onClick={() => {
                                                        set(scope, need);
                                                    }}
                                                    className={cn(
                                                        'rounded-md px-2.5 py-1 text-xs font-medium transition-colors',
                                                        needOf(scope) === need ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground',
                                                    )}
                                                >
                                                    {t(`apps.scope.${need}`)}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                        </div>
                    </div>
                ))}
            </div>
        </fieldset>
    );
}

/** Each non-empty line, trimmed. */
const linesOf = (text: string): string[] =>
    text
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '');

/** The addresses the app may send people back to, one a line. */
function RedirectsField({
    value,
    onChange,
    label,
}: {
    value: string;
    onChange: (value: string) => void;
    label: string;
}): React.ReactElement {
    return (
        <div className="space-y-2">
            <Label htmlFor="app-redirects">{label}</Label>
            <textarea
                id="app-redirects"
                required
                rows={3}
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
                className="w-full rounded-md border border-input bg-card px-3 py-2 font-mono text-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                placeholder="https://app.example.com/oauth/callback"
            />
        </div>
    );
}

function NewAppForm({
    scopes,
    run,
    t,
    onMade,
}: {
    scopes: string[];
    run: Run;
    t: Translate;
    onMade: (app: App, secret: string) => void;
}): React.ReactElement {
    const [name, setName] = useState('');
    const [redirects, setRedirects] = useState('');
    const [needed, setNeeded] = useState<string[]>([]);
    const [optional, setOptional] = useState<string[]>([]);
    const [error, setError] = useState<string | null>(null);

    const create = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setError(null);
        const body = {
            name,
            redirect_uris: linesOf(redirects),
            scopes: needed,
            optional_scopes: optional,
        };
        const result = await run(() => sendJson('/portal/api/developer/apps', 'POST', body));
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        const app = result.data['app'] as { id: string; name: string };
        onMade(
            {
                id: app.id,
                name: app.name,
                redirect_uris: body.redirect_uris,
                scopes: needed,
                optional_scopes: optional,
                installs: 0,
                revoked: false,
            },
            typeof result.data['client_secret'] === 'string' ? result.data['client_secret'] : '',
        );
    };

    return (
        <form onSubmit={(event) => void create(event)} className="space-y-5">
            <div className="space-y-2">
                <Label htmlFor="app-name">{t('apps.name')}</Label>
                <Input
                    id="app-name"
                    required
                    maxLength={80}
                    value={name}
                    onChange={(e) => {
                        setName(e.target.value);
                    }}
                />
            </div>
            <RedirectsField value={redirects} onChange={setRedirects} label={t('apps.redirect')} />
            <ScopeMatrix
                scopes={scopes}
                needed={needed}
                optional={optional}
                t={t}
                onChange={(nextNeeded, nextOptional) => {
                    setNeeded(nextNeeded);
                    setOptional(nextOptional);
                }}
            />
            {error !== null ? (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            ) : null}
            <div className="flex justify-end border-t border-border pt-5">
                <Button type="submit" disabled={name === '' || needed.length === 0}>
                    {t('apps.create')}
                </Button>
            </div>
        </form>
    );
}

function AppList({ list, t }: { list: App[]; t: Translate }): React.ReactElement {
    return (
        <Card className="h-fit">
            <div className="border-b border-border px-5 py-4">
                <h2 className="text-base font-semibold">{t('apps.list')}</h2>
            </div>
            {list.length === 0 ? (
                <div className="flex flex-col items-center px-6 py-10 text-center">
                    <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-muted">
                        <AppWindow className="h-5 w-5 text-muted-foreground" aria-hidden="true" />
                    </span>
                    <p className="mt-3 text-sm text-muted-foreground">{t('apps.empty')}</p>
                </div>
            ) : (
                <ul className="divide-y divide-border">
                    {list.map((app) => (
                        <li key={app.id} className="flex items-center gap-3 px-5 py-4">
                            <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-foreground text-sm font-semibold text-background">
                                {app.name.slice(0, 1).toUpperCase()}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-semibold">{app.name}</p>
                                <p className="truncate font-mono text-xs text-muted-foreground">{app.id}</p>
                            </div>
                            {app.revoked ? (
                                <span className="rounded-full border border-border bg-muted px-2.5 py-1 text-xs font-semibold text-muted-foreground">{t('apps.revoked')}</span>
                            ) : (
                                <span className="text-xs text-muted-foreground">{t('apps.installs', { n: app.installs })}</span>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}

/** The developer's OAuth apps and a new one, whose client secret shows once. */
export default function DeveloperApps({ user, apps, scopes }: Props): React.ReactElement {
    const t = translator(languageOf(user?.language));
    const { run, dialog } = usePasswordConfirm();
    const [list, setList] = useState(apps);
    const [made, setMade] = useState<{ id: string; secret: string } | null>(null);

    return (
        <DeveloperPage user={user} t={t} page="developer-apps" title={t('apps.title')} subtitle={t('apps.subtitle')}>
            {dialog}
            <div className="grid grid-cols-1 gap-6 xl:grid-cols-[1.5fr_1fr]">
                {made !== null ? (
                    <div role="status" className="space-y-3 rounded-2xl border border-amber-500/30 bg-amber-50 p-5 xl:col-span-2">
                        <p className="text-sm font-semibold text-amber-900">{t('apps.secretOnce')}</p>
                        {[
                            [t('apps.clientId'), made.id],
                            [t('apps.secret'), made.secret],
                        ].map(([label, value]) => (
                            <div key={label} className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <span className="w-32 shrink-0 text-xs font-medium text-amber-900">{label}</span>
                                <code className="block flex-1 rounded-lg border border-amber-500/30 bg-white px-3 py-2 font-mono text-sm break-all">{value}</code>
                                <CopyButton text={value ?? ''} />
                            </div>
                        ))}
                    </div>
                ) : null}
                <Card>
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-base font-semibold">{t('apps.new')}</h2>
                    </div>
                    <div className="p-5">
                        <NewAppForm
                            scopes={scopes}
                            run={run}
                            t={t}
                            onMade={(app, secret) => {
                                setMade({ id: app.id, secret });
                                setList([app, ...list]);
                            }}
                        />
                    </div>
                </Card>
                <AppList list={list} t={t} />
            </div>
        </DeveloperPage>
    );
}
