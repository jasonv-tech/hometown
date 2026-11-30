import React from 'react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { TwoFactorCard } from '@/components/security/TwoFactorCard';

/** Where a role that needs two-factor sign-in is sent until it has an authenticator app; then on to where it was going. */
export default function TwoFactorSetupPage({ next }: { next: string }): React.ReactElement {
    return (
        <div className="flex min-h-screen items-start justify-center bg-background px-4 pt-14 pb-12 text-foreground">
            <div className="w-full max-w-xl">
                <div className="mb-8 text-center">
                    <a href="/" className="mb-5 inline-block">
                        <BrandLogo className="mx-auto h-14 w-auto md:h-16" />
                    </a>
                    <h1 className="text-2xl font-semibold tracking-tight text-balance">Set up two-factor sign-in</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Your account manages the Estimate API, so it signs in with a code from an authenticator app too.
                    </p>
                </div>
                {/* Saving the recovery codes is the last step: it goes on to the panel. */}
                <TwoFactorCard
                    heading={false}
                    onFinished={() => {
                        window.location.assign(next);
                    }}
                />
            </div>
        </div>
    );
}
