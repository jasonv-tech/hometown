import React, { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendJson, text, type Run } from './usePasswordConfirm';

/** Turning the authenticator app on: the QR code and its key, then a first code from the app. */

interface Setup {
    secret: string;
    uri: string;
    qr_svg: string;
}

const codesOf = (value: unknown): string[] =>
    Array.isArray(value) ? value.filter((c): c is string => typeof c === 'string') : [];

export function TwoFactorSetUp({
    run,
    onEnabled,
}: {
    run: Run;
    onEnabled: (codes: string[]) => Promise<void>;
}): React.ReactElement {
    const [setup, setSetup] = useState<Setup | null>(null);
    const [error, setError] = useState<string | null>(null);

    const begin = async (): Promise<void> => {
        setError(null);
        const result = await run(() => sendJson('/account/two-factor'));
        if (result === null) return;
        const secret = text(result.data['secret']);
        const svg = text(result.data['qr_svg']);
        const uri = text(result.data['uri']);
        if (result.ok && secret !== null && svg !== null && uri !== null) setSetup({ secret, uri, qr_svg: svg });
        else setError(firstError(result.data));
    };

    if (setup !== null) {
        return (
            <ConfirmCode
                setup={setup}
                onCancel={() => {
                    setSetup(null);
                }}
                onEnabled={async (codes) => {
                    setSetup(null);
                    await onEnabled(codes);
                }}
            />
        );
    }

    return (
        <div className="space-y-2">
            {error && (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
            <Button
                onClick={() => {
                    void begin();
                }}
            >
                Set up an authenticator app
            </Button>
        </div>
    );
}

/** The key behind the QR code: to type into the app, to copy, or to open the app on this same phone. */
function SetupKey({ setup }: { setup: Setup }): React.ReactElement {
    return (
        <div className="min-w-0 space-y-2 text-sm">
            <p className="text-foreground">Scan the code with your authenticator app, or type this key into it:</p>
            <code className="block rounded-md bg-muted px-3 py-2 font-mono text-xs tracking-wider break-words text-foreground">
                {setup.secret.match(/.{1,4}/g)?.join(' ')}
            </code>
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => {
                        void navigator.clipboard.writeText(setup.secret);
                        toast.success('Key copied');
                    }}
                >
                    Copy key
                </Button>
                <Button type="button" variant="outline" asChild>
                    <a href={setup.uri}>Open in the app on this phone</a>
                </Button>
            </div>
        </div>
    );
}

function ConfirmCode({
    setup,
    onCancel,
    onEnabled,
}: {
    setup: Setup;
    onCancel: () => void;
    onEnabled: (codes: string[]) => Promise<void>;
}): React.ReactElement {
    const [code, setCode] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const digits = code.replace(/\s/g, '');

    const confirm = async (): Promise<void> => {
        setBusy(true);
        setError(null);
        const result = await sendJson('/account/two-factor/confirm', 'POST', { code: digits });
        setBusy(false);
        if (result.ok) await onEnabled(codesOf(result.data['recovery_codes']));
        else setError(firstError(result.data));
    };

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                void confirm();
            }}
            className="space-y-4"
        >
            <div className="flex flex-col gap-4 sm:flex-row sm:items-start">
                <img
                    className="h-48 w-48 shrink-0 rounded-md bg-white p-2"
                    src={`data:image/svg+xml;charset=utf-8,${encodeURIComponent(setup.qr_svg)}`}
                    alt="QR code to add this account to an authenticator app"
                />
                <SetupKey setup={setup} />
            </div>
            <div className="max-w-xs space-y-1.5">
                <Label htmlFor="two-factor-code">The 6-digit code the app shows</Label>
                <Input
                    id="two-factor-code"
                    inputMode="numeric"
                    autoComplete="one-time-code"
                    maxLength={7}
                    value={code}
                    onChange={(e) => {
                        setCode(e.target.value);
                    }}
                />
            </div>
            {error === null ? null : (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
            <div className="flex flex-wrap gap-2">
                <Button type="submit" loading={busy} disabled={digits.length !== 6}>
                    Turn on
                </Button>
                <Button type="button" variant="outline" onClick={onCancel}>
                    Cancel
                </Button>
            </div>
        </form>
    );
}
