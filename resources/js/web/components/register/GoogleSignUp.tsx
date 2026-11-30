import type { ReactElement } from 'react';
import { GoogleButton, OrDivider } from '@/components/shared/GoogleButton';

/** Google sign-up, and the link to sign in for someone who already has an account. */
export default function GoogleSignUp(): ReactElement {
    return (
        <>
            <OrDivider />
            <GoogleButton />
            {/* The other page's link, centered, as on the sign-in page. */}
            <div className="pt-2">
                <p className="text-center text-sm text-muted-foreground">
                    Already have an account?{' '}
                    <a
                        href="/login"
                        className="font-semibold text-foreground transition-colors hover:text-foreground/80"
                    >
                        Sign in
                    </a>
                </p>
            </div>
        </>
    );
}
