import type { ReactElement, ReactNode } from 'react';
import { Mail, RefreshCw, CheckCircle, ArrowRight } from 'lucide-react';
import { brandStyle } from '@/lib/brandColor';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { CodeBoxes } from '@/web/components/verify-email/CodeBoxes';
import { useVerifyCode, type VerifyCode } from '@/web/components/verify-email/useVerifyCode';

interface VerifyEmailPageProps {
    user: { is_contractor?: boolean } | null;
    email: string | null;
    /** The pro whose invitation is waiting on this code, if any. */
    inviteCompany?: string | null;
    /** That pro's color, kept from the invitation through sign-up. */
    inviteBrandColor?: string | null;
}

function Verified({
    connectedTo,
    brandColor,
}: {
    connectedTo: string | null;
    brandColor: string | null;
}): ReactElement {
    return (
        <div
            className="flex min-h-screen items-center justify-center bg-background px-4 py-12 text-foreground"
            style={brandStyle(brandColor)}
        >
            <div className="w-full max-w-sm rounded-xl border border-border bg-card p-8 text-center shadow-sm">
                <div className="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-green-100 dark:bg-green-500/10">
                    <CheckCircle className="h-7 w-7 text-green-600 dark:text-green-500" />
                </div>
                <h1 className="mb-1 text-xl font-semibold">Email verified</h1>
                {connectedTo ? (
                    <p className="mb-3 text-sm text-pretty text-muted-foreground">
                        You're connected with {connectedTo}. Their quotes, appointments, and invoices are in your
                        account.
                    </p>
                ) : null}
                <p className="text-xs text-muted-foreground">Taking you to your account…</p>
            </div>
        </div>
    );
}

/** Verify, and ask for a new code once a minute. */
function CodeActions({ v }: { v: VerifyCode }): ReactElement {
    let resendLabel: ReactNode = 'Resend code';
    if (v.resending) {
        resendLabel = (
            <span className="inline-flex items-center gap-1.5">
                <RefreshCw className="h-3.5 w-3.5 animate-spin" />
                Sending...
            </span>
        );
    } else if (v.cooldown > 0) {
        resendLabel = `Resend in ${String(v.cooldown)}s`;
    }
    return (
        <>
            {/* Verify button */}
            <button
                onClick={() => void v.verify(v.code.join(''))}
                disabled={v.busy || v.code.some((d) => !d)}
                className="mb-4 flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C] disabled:cursor-not-allowed disabled:opacity-50"
            >
                {v.busy ? (
                    <RefreshCw className="h-4 w-4 animate-spin" />
                ) : (
                    <>
                        <span>Verify email</span>
                        <ArrowRight className="h-4 w-4" />
                    </>
                )}
            </button>

            {/* Resend */}
            <div className="text-center text-sm">
                <p className="mb-1 text-muted-foreground">Didn't receive the code?</p>
                <button
                    onClick={() => void v.resend()}
                    disabled={v.resending || v.cooldown > 0}
                    className="font-medium text-foreground transition-all hover:text-foreground/80 disabled:opacity-50"
                >
                    {resendLabel}
                </button>
            </div>
        </>
    );
}

export default function VerifyEmailPage({
    user,
    email,
    inviteCompany = null,
    inviteBrandColor = null,
}: VerifyEmailPageProps): ReactElement {
    const home = user?.is_contractor ? '/portal/contractor/onboarding' : '/portal/client';
    const v = useVerifyCode(home);

    // Success state
    if (v.verified) {
        return <Verified connectedTo={v.verified.connectedTo} brandColor={inviteBrandColor} />;
    }
    return (
        <div
            className="flex min-h-screen items-center justify-center bg-background px-4 py-12 text-foreground"
            style={brandStyle(inviteBrandColor)}
        >
            <div className="w-full max-w-sm">
                {/* Logo */}
                <div className="mb-8 text-center">
                    <a href="/" className="mb-5 inline-block">
                        <BrandLogo className="mx-auto h-14 w-auto md:h-16" />
                    </a>
                </div>

                {/* Card */}
                <div className="rounded-xl border border-border bg-card p-6 shadow-sm">
                    {/* Icon */}
                    <div className="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                        <Mail className="h-6 w-6 text-foreground" />
                    </div>

                    <h1 className="mb-1 text-center text-xl font-semibold">Check your email</h1>
                    <p className="mb-6 text-center text-sm text-muted-foreground">
                        We sent a 6-digit code to <span className="font-medium text-foreground">{email}</span>
                        {inviteCompany ? <>. Enter it to connect with {inviteCompany}.</> : null}
                    </p>

                    <CodeBoxes
                        code={v.code}
                        digitsRef={v.digitsRef}
                        error={Boolean(v.error)}
                        disabled={v.busy}
                        onDigit={v.onDigit}
                        onBack={v.onBack}
                        onPaste={v.onPaste}
                    />

                    {/* Error */}
                    {v.error ? <p className="mb-4 text-center text-sm text-destructive">{v.error}</p> : null}

                    <CodeActions v={v} />

                    {/* Skip */}
                    <div className="mt-5 border-t border-border pt-5 text-center">
                        <button
                            onClick={() => {
                                window.location.href = home;
                            }}
                            className="text-xs text-muted-foreground transition-all hover:text-foreground"
                        >
                            Skip for now, I'll verify later
                        </button>
                    </div>
                </div>

                {/* Help */}
                <p className="mt-5 text-center text-xs leading-relaxed text-muted-foreground">
                    The code expires in 24 hours. Check your spam folder if you don't see it.
                </p>
            </div>
        </div>
    );
}
