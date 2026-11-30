import { useEffect, useRef, useState, type FormEvent, type ReactElement } from 'react';
import { Mail, Lock, ArrowRight, AlertCircle } from 'lucide-react';
import MigrationLoader from '@/components/MigrationLoader';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { GoogleButton, OrDivider } from '@/components/shared/GoogleButton';
import { csrfToken } from '@/lib/csrf';
import { carryGuestChat, continueInPortalChat, keepGuestSessionFromLink } from '@/lib/guestMigration';
import { readJsonOrNull } from '@/lib/json';

interface Credentials {
    email: string;
    password: string;
    remember: boolean;
}

const INPUT =
    'w-full rounded-lg border border-border bg-muted py-2.5 pr-3 pl-10 text-sm transition-all placeholder:text-muted-foreground/60 focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none';

/** The sign-in request; then a waiting guest chat moves into the account, or the server's page opens. */
function useSignIn() {
    const [isLoading, setIsLoading] = useState(false);
    const [isMigrating, setIsMigrating] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        keepGuestSessionFromLink();
    }, []);

    const signIn = async (credentials: Credentials): Promise<void> => {
        setIsLoading(true);
        setError('');
        try {
            // return_to rides on the URL (WebAuthController::login reads the query).
            const response = await fetch(`/login${window.location.search}`, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(credentials),
            });
            const data = await readJsonOrNull<{ redirect?: string; message?: string }>(response);
            if (!response.ok) {
                setError(data?.message ?? 'We couldn’t sign you in. Check your email and password, and try again.');
                return;
            }
            if (
                await carryGuestChat(() => {
                    setIsMigrating(true);
                })
            )
                continueInPortalChat();
            else window.location.href = data?.redirect ?? '/portal/client';
        } catch {
            setError('We couldn’t sign you in. Try again.');
        } finally {
            setIsLoading(false);
        }
    };

    return { isLoading, isMigrating, error, signIn };
}

function CredentialFields({
    credentials,
    setCredentials,
    focusPassword,
}: {
    credentials: Credentials;
    setCredentials: (next: Credentials) => void;
    focusPassword: boolean;
}): ReactElement {
    const passwordRef = useRef<HTMLInputElement>(null);
    // Back from a verification email, the email is known and the password is what is left to type.
    useEffect(() => {
        if (focusPassword) passwordRef.current?.focus();
    }, [focusPassword]);

    return (
        <>
            <div>
                <label htmlFor="login-email" className="mb-1.5 block text-sm font-medium">
                    Email
                </label>
                <div className="relative">
                    <Mail className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        id="login-email"
                        type="email"
                        autoComplete="email"
                        value={credentials.email}
                        onChange={(e) => {
                            setCredentials({ ...credentials, email: e.target.value });
                        }}
                        className={INPUT}
                        placeholder="you@example.com"
                        required
                    />
                </div>
            </div>
            <div>
                <label htmlFor="login-password" className="mb-1.5 block text-sm font-medium">
                    Password
                </label>
                <div className="relative">
                    <Lock className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        id="login-password"
                        ref={passwordRef}
                        type="password"
                        autoComplete="current-password"
                        value={credentials.password}
                        onChange={(e) => {
                            setCredentials({ ...credentials, password: e.target.value });
                        }}
                        className={INPUT}
                        placeholder="Enter your password"
                        required
                    />
                </div>
            </div>
            <div className="flex items-center justify-between text-sm">
                <label className="flex cursor-pointer items-center gap-2">
                    <input
                        type="checkbox"
                        className="h-3.5 w-3.5 rounded border-border bg-muted accent-primary"
                        checked={credentials.remember}
                        onChange={(e) => {
                            setCredentials({ ...credentials, remember: e.target.checked });
                        }}
                    />
                    <span className="text-muted-foreground">Remember me</span>
                </label>
                <a href="/reset-password" className="text-foreground transition-all hover:text-foreground/80">
                    Forgot your password?
                </a>
            </div>
        </>
    );
}

function Heading({ verifying }: { verifying: boolean }): ReactElement {
    return (
        <div className="mb-8 text-center">
            <a href="/" className="mb-5 inline-block">
                <BrandLogo className="mx-auto h-14 w-auto md:h-16" />
            </a>
            <h1 className="text-2xl font-semibold tracking-tight text-balance">
                {verifying ? 'Sign in to verify your email' : 'Sign in to your account'}
            </h1>
            <p className="mt-1 text-sm text-muted-foreground">
                {verifying
                    ? 'Use the email and password you signed up with.'
                    : 'Welcome back. Enter your credentials below.'}
            </p>
        </div>
    );
}

export default function LoginPage(): ReactElement {
    // Filled in when the link in a verification email sent them here.
    const [knownEmail] = useState(() => document.getElementById('web-app')?.dataset['email'] ?? '');
    const [credentials, setCredentials] = useState<Credentials>({ email: knownEmail, password: '', remember: true });
    // Sent here by the link in a verification email, which only the account's own session verifies
    // (WebEmailVerificationController).
    const [verifying] = useState(() =>
        (new URLSearchParams(window.location.search).get('return_to') ?? '').startsWith('/email/verify/'),
    );
    const { isLoading, isMigrating, error, signIn } = useSignIn();

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        void signIn(credentials);
    };

    return (
        <div className="flex min-h-screen items-start justify-center bg-background px-4 pt-14 pb-12 text-foreground">
            <MigrationLoader isVisible={isMigrating} />
            <div className="w-full max-w-sm">
                <Heading verifying={verifying} />
                <div className="rounded-xl border border-border bg-card p-6 shadow-sm">
                    {error && (
                        <div className="mb-5 flex items-start gap-2.5 rounded-lg border border-destructive/30 bg-destructive/5 p-3">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-destructive" />
                            <span className="text-sm text-destructive">{error}</span>
                        </div>
                    )}
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <CredentialFields
                            credentials={credentials}
                            setCredentials={setCredentials}
                            focusPassword={knownEmail !== ''}
                        />
                        <button
                            type="submit"
                            disabled={isLoading}
                            className="flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-2.5 text-sm font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span>{isLoading ? 'Signing in…' : 'Sign in'}</span>
                            {!isLoading && <ArrowRight className="h-4 w-4" />}
                        </button>
                    </form>
                    {/* Google takes back an account nobody verified and replaces its password (WebAuthController), so it
                        is not offered to someone finishing their own verification. */}
                    {!verifying && (
                        <>
                            <OrDivider className="my-5" />
                            <GoogleButton />
                        </>
                    )}
                </div>
                {!verifying && (
                    <p className="mt-6 text-center text-sm text-muted-foreground">
                        Don't have an account?{' '}
                        <a
                            href="/register"
                            className="font-medium text-foreground transition-all hover:text-foreground/80"
                        >
                            Create one
                        </a>
                    </p>
                )}
                <p className="mt-3 text-center">
                    <a href="/" className="text-xs text-muted-foreground transition-all hover:text-foreground">
                        Back to home
                    </a>
                </p>
            </div>
        </div>
    );
}
