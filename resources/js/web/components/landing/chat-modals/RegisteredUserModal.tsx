import type { ReactElement } from 'react';
import { User as UserIcon, X } from 'lucide-react';

export function RegisteredUserModal(): ReactElement {
    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label="Account detected"
            className="fixed inset-0 z-[60] flex items-center justify-center bg-black/70 p-4"
        >
            <div className="relative mx-4 w-full max-w-md rounded-2xl border border-border bg-card p-8 text-center shadow-md">
                <a
                    href="/about"
                    aria-label="Close"
                    title="Close and go to About"
                    className="absolute top-3 right-3 flex h-8 w-8 items-center justify-center rounded-full text-muted-foreground transition hover:bg-muted hover:text-foreground"
                >
                    <X className="h-4 w-4" />
                </a>
                <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                    <UserIcon className="h-7 w-7 text-foreground" aria-hidden="true" />
                </div>
                <h3 className="mb-3 text-xl font-bold text-foreground">We detected your account</h3>
                <p className="mb-6 leading-relaxed text-muted-foreground">
                    It looks like you already have an account with us. This public chat is for guests only. Please sign
                    in to access all features and your conversation history.
                </p>
                <div className="flex flex-col gap-3">
                    <a
                        href="/login"
                        className="w-full rounded-xl bg-primary py-3 text-center font-semibold text-primary-foreground transition hover:bg-[#D3AA2C]"
                    >
                        Sign in
                    </a>
                    <a
                        href="/register"
                        className="w-full rounded-xl border-2 border-border py-3 text-center font-semibold text-foreground transition hover:border-primary hover:bg-muted"
                    >
                        Create a new account
                    </a>
                </div>
            </div>
        </div>
    );
}
