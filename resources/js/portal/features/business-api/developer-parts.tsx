import React, { useState } from 'react';
import type { LucideIcon } from 'lucide-react';
import { AlertTriangle, CalendarDays, Check, Copy, Globe, KeyRound, MessageSquare, Plug, Receipt, Star, Users } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import { cn } from '@/lib/utils';

/** A day as a US pro reads it: Nov 3, 2026. */
const dayOf = (iso: string): string =>
    new Date(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

export interface BusinessKey {
    id: string;
    name: string;
    prefix: string;
    scopes: string[];
    last_used_at: string | null;
    revoked_at: string | null;
    created_at: string | null;
}

export interface ConnectedApp {
    id: number;
    name: string;
    scopes: string[];
    connected_at: string;
}

const MODULES: { icon: LucideIcon; label: string; text: string; scopes: string[] }[] = [
    { icon: Users, label: 'Customers and jobs', text: 'Your customer list and the jobs on it.', scopes: ['customers:read', 'customers:write', 'jobs:read', 'jobs:write'] },
    { icon: Receipt, label: 'Estimates and invoices', text: 'Estimates, invoices, receipts and mileage.', scopes: ['estimates:read', 'estimates:write'] },
    { icon: CalendarDays, label: 'Calendar', text: 'Appointments and the hours you block off.', scopes: ['schedule:read', 'schedule:write'] },
    { icon: MessageSquare, label: 'Messages', text: 'Your conversations with customers.', scopes: ['messages:read', 'messages:write'] },
    { icon: Star, label: 'Reviews', text: 'The reviews on your profile, read only.', scopes: ['reviews:read'] },
    { icon: Globe, label: 'Profile and social', text: 'Your public profile and your posts.', scopes: ['social:read', 'social:write'] },
];

/** The modules a scope list reaches, by name, for a short line under a key or an app. */
export function modulesOf(scopes: string[]): string {
    const names = MODULES.filter((m) => m.scopes.some((s) => scopes.includes(s))).map((m) => m.label);
    return names.length === 0 ? 'Nothing yet' : names.join(' · ');
}

/** A copy button that says it worked. */
export function CopyButton({ text, label = 'Copy' }: { text: string; label?: string }): React.ReactElement {
    const [done, setDone] = useState(false);
    return (
        <Button
            variant="outline"
            size="sm"
            onClick={() => {
                void navigator.clipboard.writeText(text).then(() => {
                    setDone(true);
                    window.setTimeout(() => {
                        setDone(false);
                    }, 1600);
                });
            }}
        >
            {done ? <Check aria-hidden="true" /> : <Copy aria-hidden="true" />}
            {done ? 'Copied' : label}
        </Button>
    );
}

/** A new key's secret, shown this once, in a band that does not let it be missed. */
export function SecretOnce({ secret }: { secret: string }): React.ReactElement {
    return (
        <div role="status" className="rounded-2xl border border-amber-500/30 bg-amber-50 p-5">
            <p className="flex items-center gap-2 text-sm font-semibold text-amber-900">
                <AlertTriangle className="h-4 w-4" aria-hidden="true" />
                Copy this key now. It will not show again.
            </p>
            <div className="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
                <code className="block flex-1 rounded-lg border border-amber-500/30 bg-white px-3 py-2.5 font-mono text-sm break-all">
                    {secret}
                </code>
                <CopyButton text={secret} label="Copy key" />
            </div>
        </div>
    );
}

/** Name a key and pick what it can reach, one module at a time. */
export function NewKeyForm({ run, onMade }: { run: Run; onMade: (key: BusinessKey, secret: string) => void }): React.ReactElement {
    const [name, setName] = useState('');
    const [chosen, setChosen] = useState<string[]>(MODULES[0]?.scopes ?? []);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const toggle = (scopes: string[]): void => {
        setChosen((now) =>
            scopes.every((s) => now.includes(s)) ? now.filter((s) => !scopes.includes(s)) : [...new Set([...now, ...scopes])],
        );
    };
    const create = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setError(null);
        setBusy(true);
        const result = await run(() => sendJson('/portal/contractor/api/developer/keys', 'POST', { name, scopes: chosen }));
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        onMade(result.data['key'] as BusinessKey, typeof result.data['secret'] === 'string' ? result.data['secret'] : '');
        setName('');
    };

    return (
        <form onSubmit={(event) => void create(event)} className="space-y-6">
            <div className="space-y-2">
                <Label htmlFor="key-name">Name</Label>
                <Input
                    id="key-name"
                    required
                    maxLength={80}
                    value={name}
                    onChange={(e) => {
                        setName(e.target.value);
                    }}
                    placeholder="The tool that will use it, like My CRM"
                />
            </div>
            <fieldset>
                <legend className="text-sm font-medium">What it can reach</legend>
                <div className="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    {MODULES.map(({ icon: Icon, label, text, scopes }) => {
                        const on = scopes.every((s) => chosen.includes(s));
                        return (
                            <label
                                key={label}
                                className={cn(
                                    'flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors',
                                    on ? 'border-foreground/40 bg-muted/60' : 'border-border hover:border-foreground/20',
                                )}
                            >
                                <Checkbox
                                    checked={on}
                                    onCheckedChange={() => {
                                        toggle(scopes);
                                    }}
                                    className="mt-0.5"
                                />
                                <span className="min-w-0">
                                    <span className="flex items-center gap-2 text-sm font-medium">
                                        <Icon className="h-4 w-4 text-muted-foreground" aria-hidden="true" />
                                        {label}
                                    </span>
                                    <span className="mt-0.5 block text-xs text-muted-foreground">{text}</span>
                                </span>
                            </label>
                        );
                    })}
                </div>
            </fieldset>
            {error !== null && (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
            <div className="flex items-center justify-between gap-3 border-t border-border pt-5">
                <p className="text-xs text-muted-foreground">You confirm your password before a key is made.</p>
                <Button type="submit" disabled={busy || name.trim() === '' || chosen.length === 0}>
                    <KeyRound aria-hidden="true" />
                    Make key
                </Button>
            </div>
        </form>
    );
}

/** The pro's keys: what each reaches, when it was last used, and the way to revoke it. */
export function KeyList({ keys, onRevoke }: { keys: BusinessKey[]; onRevoke: (key: BusinessKey) => Promise<void> }): React.ReactElement {
    if (keys.length === 0) {
        return (
            <div className="flex flex-col items-center px-6 py-10 text-center">
                <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-muted">
                    <KeyRound className="h-5 w-5 text-muted-foreground" aria-hidden="true" />
                </span>
                <p className="mt-3 text-sm font-semibold">No keys yet</p>
                <p className="mt-1 text-sm text-muted-foreground">The keys you make show here, with what each one reaches.</p>
            </div>
        );
    }
    return (
        <ul className="divide-y divide-border">
            {keys.map((key) => (
                <li key={key.id} className="flex flex-wrap items-center gap-4 px-5 py-4">
                    <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                        <KeyRound className="h-4 w-4 text-foreground" aria-hidden="true" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <p className="flex flex-wrap items-center gap-2 text-sm font-semibold">
                            {key.name}
                            <code className="rounded-md bg-muted px-1.5 py-0.5 font-mono text-xs font-normal text-muted-foreground">
                                {key.prefix}…
                            </code>
                        </p>
                        <p className="mt-0.5 truncate text-xs text-muted-foreground">{modulesOf(key.scopes)}</p>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {key.last_used_at === null ? 'Never used' : `Used ${dayOf(key.last_used_at)}`}
                    </p>
                    {key.revoked_at === null ? (
                        <>
                            <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                <span className="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true" />
                                Active
                            </span>
                            <Button variant="outline" size="sm" onClick={() => void onRevoke(key)}>
                                Revoke
                            </Button>
                        </>
                    ) : (
                        <span className="rounded-full border border-border bg-muted px-2.5 py-1 text-xs font-semibold text-muted-foreground">
                            Revoked
                        </span>
                    )}
                </li>
            ))}
        </ul>
    );
}

/** The apps the pro let into their account; disconnecting one ends its access at once. */
export function ConnectedApps({ apps }: { apps: ConnectedApp[] }): React.ReactElement {
    const [list, setList] = useState(apps);
    const disconnect = async (app: ConnectedApp): Promise<void> => {
        const result = await sendJson(`/portal/contractor/api/developer/apps/${String(app.id)}/disconnect`, 'POST', {});
        if (result.ok) setList((result.data['apps'] as ConnectedApp[] | undefined) ?? []);
    };

    return (
        <Card>
            <div className="flex items-center justify-between gap-4 border-b border-border px-5 py-4">
                <div>
                    <h2 className="text-base font-semibold">Connected apps</h2>
                    <p className="text-sm text-muted-foreground">Apps you let into your account. Disconnect one and its access ends at once.</p>
                </div>
            </div>
            {list.length === 0 ? (
                <div className="flex flex-col items-center px-6 py-10 text-center">
                    <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-muted">
                        <Plug className="h-5 w-5 text-muted-foreground" aria-hidden="true" />
                    </span>
                    <p className="mt-3 text-sm font-semibold">No apps connected</p>
                    <p className="mt-1 text-sm text-muted-foreground">When you connect an app from the store, it shows here.</p>
                </div>
            ) : (
                <ul className="divide-y divide-border">
                    {list.map((app) => (
                        <li key={app.id} className="flex flex-wrap items-center gap-4 px-5 py-4">
                            <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-foreground text-sm font-semibold text-background">
                                {app.name.slice(0, 1).toUpperCase()}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-semibold">{app.name}</p>
                                <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                    Connected {dayOf(app.connected_at)} · {modulesOf(app.scopes)}
                                </p>
                            </div>
                            <Button variant="outline" size="sm" onClick={() => void disconnect(app)}>
                                Disconnect
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}
