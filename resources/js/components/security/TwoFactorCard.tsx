import React, { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { TwoFactorSetUp } from './TwoFactorSetupFlow';
import { firstError, sendJson, usePasswordConfirm, type Run } from './usePasswordConfirm';

/**
 * The authenticator app on the account: set it up with a QR code and a first code, keep the recovery
 * codes, make new ones, or remove it. Each change but the first code asks for the password.
 */

interface Status {
    enabled: boolean;
    confirmed_at: string | null;
    recovery_codes_left: number | null;
    required: boolean;
}

async function fetchStatus(): Promise<Status | null> {
    const res = await fetch('/account/two-factor/status', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    return res.ok ? ((await res.json()) as Status) : null;
}

const codesOf = (value: unknown): string[] =>
    Array.isArray(value) ? value.filter((c): c is string => typeof c === 'string') : [];

function Heading({ required }: { required: boolean }): React.ReactElement {
    return (
        <CardHeader>
            <CardTitle className="text-base font-semibold">Two-factor sign-in</CardTitle>
            <CardDescription>
                {required
                    ? 'Your role needs a code from an authenticator app each time you sign in.'
                    : 'Ask for a code from an authenticator app each time you sign in, after your password.'}
            </CardDescription>
        </CardHeader>
    );
}

/** Loading, on with its recovery codes, or off with the way to turn it on. */
function StatusBody({
    status,
    run,
    onCodes,
    onChanged,
    onEnabled,
}: {
    status: Status | null;
    run: Run;
    onCodes: (codes: string[]) => void;
    onChanged: () => Promise<void>;
    onEnabled: (codes: string[]) => Promise<void>;
}): React.ReactElement {
    if (status === null) return <p className="text-sm text-muted-foreground">Loading…</p>;
    return status.enabled ? (
        <EnabledRow status={status} run={run} onCodes={onCodes} onChanged={onChanged} />
    ) : (
        <TwoFactorSetUp run={run} onEnabled={onEnabled} />
    );
}

/**
 * heading: false on a page whose own title already names the step. onFinished: where the person goes once the recovery
 * codes are saved; without it the card stays put.
 */
export function TwoFactorCard({
    onEnabled,
    onFinished,
    heading = true,
}: { onEnabled?: () => void; onFinished?: () => void; heading?: boolean } = {}): React.ReactElement {
    const [status, setStatus] = useState<Status | null>(null);
    const [codes, setCodes] = useState<string[] | null>(null);
    const { run, dialog } = usePasswordConfirm();

    const reload = async (): Promise<void> => {
        setStatus(await fetchStatus());
    };

    useEffect(() => {
        let alive = true;
        void fetchStatus().then((loaded) => {
            if (alive) setStatus(loaded);
        });
        return () => {
            alive = false;
        };
    }, []);

    return (
        <Card>
            {heading ? <Heading required={status?.required === true} /> : null}
            <CardContent className={heading ? 'space-y-4' : 'space-y-4 pt-6'}>
                {codes === null ? null : (
                    <RecoveryCodes
                        codes={codes}
                        onDone={() => {
                            setCodes(null);
                            onFinished?.();
                        }}
                    />
                )}
                <StatusBody
                    status={status}
                    run={run}
                    onCodes={setCodes}
                    onChanged={reload}
                    onEnabled={async (fresh) => {
                        setCodes(fresh);
                        await reload();
                        onEnabled?.();
                    }}
                />
            </CardContent>
            {dialog}
        </Card>
    );
}

function RecoveryCodes({ codes, onDone }: { codes: string[]; onDone: () => void }): React.ReactElement {
    return (
        <div className="space-y-3 rounded-lg border border-border bg-muted/40 p-4">
            <p className="text-sm text-foreground">
                Save these recovery codes somewhere safe. Each one signs you in once if you lose your phone. They are
                shown only now.
            </p>
            <ul className="grid grid-cols-2 gap-x-6 gap-y-1 font-mono text-sm text-foreground">
                {codes.map((c) => (
                    <li key={c}>{c}</li>
                ))}
            </ul>
            <div className="flex flex-wrap gap-2">
                <Button onClick={onDone}>I have saved them</Button>
                <Button
                    variant="outline"
                    onClick={() => {
                        void navigator.clipboard.writeText(codes.join('\n'));
                        toast.success('Copied');
                    }}
                >
                    Copy codes
                </Button>
            </div>
        </div>
    );
}

interface EnabledProps {
    status: Status;
    run: Run;
    onCodes: (codes: string[]) => void;
    onChanged: () => Promise<void>;
}

function EnabledRow({ status, run, onCodes, onChanged }: EnabledProps): React.ReactElement {
    const since = status.confirmed_at
        ? new Date(status.confirmed_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
        : 'today';
    const left = status.recovery_codes_left ?? 0;

    const regenerate = async (): Promise<void> => {
        const result = await run(() => sendJson('/account/two-factor/recovery-codes'));
        if (result === null) return;
        if (result.ok) onCodes(codesOf(result.data['recovery_codes']));
        else toast.error(firstError(result.data));
    };

    const remove = async (): Promise<void> => {
        const result = await run(() => sendJson('/account/two-factor', 'DELETE'));
        if (result === null) return;
        if (!result.ok) {
            toast.error(firstError(result.data));
            return;
        }
        await onChanged();
        toast.success('Two-factor sign-in is off');
    };

    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm text-foreground">
                On since {since}.{' '}
                <span className="text-muted-foreground">
                    {left} recovery {left === 1 ? 'code' : 'codes'} left.
                </span>
            </p>
            <div className="flex flex-wrap gap-2">
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => {
                        void regenerate();
                    }}
                >
                    New recovery codes
                </Button>
                {!status.required && (
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            void remove();
                        }}
                    >
                        Turn off
                    </Button>
                )}
            </div>
        </div>
    );
}
