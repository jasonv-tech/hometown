import React, { useState } from 'react';
import { AlertCircle, ArrowRight, KeyRound } from 'lucide-react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { firstError, sendJson, text } from '@/components/security/usePasswordConfirm';

/** The second step of signing in, after the password: a code from the authenticator app or a recovery code. */
export default function TwoFactorChallengePage(): React.ReactElement {
    const [recovery, setRecovery] = useState(false);

    return (
        <div className="flex min-h-screen items-start justify-center bg-background px-4 pt-14 pb-12 text-foreground">
            <div className="w-full max-w-sm">
                <div className="mb-8 text-center">
                    <a href="/" className="mb-5 inline-block">
                        <BrandLogo className="mx-auto h-14 w-auto md:h-16" />
                    </a>
                    <h1 className="text-2xl font-semibold tracking-tight text-balance">Enter your sign-in code</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {recovery
                            ? 'Use one of the recovery codes you saved. Each works once.'
                            : 'Open your authenticator app and type the 6-digit code it shows.'}
                    </p>
                </div>

                <div className="rounded-xl border border-border bg-card p-6 shadow-sm">
                    <CodeForm key={recovery ? 'recovery' : 'app'} recovery={recovery} />
                    <button
                        type="button"
                        onClick={() => {
                            setRecovery(!recovery);
                        }}
                        className="mt-4 w-full text-center text-sm text-foreground transition-all hover:text-foreground/80"
                    >
                        {recovery ? 'Use a code from the app instead' : 'Lost your phone? Use a recovery code'}
                    </button>
                </div>
            </div>
        </div>
    );
}

function CodeForm({ recovery }: { recovery: boolean }): React.ReactElement {
    const [code, setCode] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    const submit = async (): Promise<void> => {
        setBusy(true);
        setError('');
        const result = await sendJson('/login/two-factor', 'POST', { code: code.trim() });
        const redirect = text(result.data['redirect']);
        if (redirect !== null) {
            window.location.href = redirect;
            return;
        }
        setBusy(false);
        setError(firstError(result.data));
    };

    return (
        <>
            {error && (
                <div className="mb-5 flex items-start gap-2.5 rounded-lg border border-destructive/30 bg-destructive/5 p-3">
                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-destructive" />
                    <span role="alert" className="text-sm text-destructive">
                        {error}
                    </span>
                </div>
            )}

            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    void submit();
                }}
                className="space-y-4"
            >
                <div>
                    <label htmlFor="two-factor-code" className="mb-1.5 block text-sm font-medium">
                        {recovery ? 'Recovery code' : 'Code'}
                    </label>
                    <div className="relative">
                        <KeyRound className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            id="two-factor-code"
                            inputMode={recovery ? 'text' : 'numeric'}
                            autoComplete="one-time-code"
                            value={code}
                            onChange={(e) => {
                                setCode(e.target.value);
                            }}
                            className="w-full rounded-lg border border-border bg-muted py-2.5 pr-3 pl-10 text-sm tracking-widest transition-all placeholder:tracking-normal placeholder:text-muted-foreground/60 focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                            placeholder={recovery ? 'abcde-12345' : '123456'}
                            required
                        />
                    </div>
                </div>

                <button
                    type="submit"
                    disabled={busy || code.trim() === ''}
                    className="flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-2.5 text-sm font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span>{busy ? 'Checking…' : 'Continue'}</span>
                    {!busy && <ArrowRight className="h-4 w-4" />}
                </button>
            </form>
        </>
    );
}
