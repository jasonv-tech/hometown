import type { ReactElement } from 'react';
import { CalendarCheck, Clock, type LucideIcon } from 'lucide-react';
import type { AuthReason } from '@/hooks/useChat';

interface AuthModalProps {
    onClose: () => void;
    sessionId?: string | null;
    /** 'limit' when the visitor used today's free turns, not a booking. */
    reason?: AuthReason;
}

const COPY: Record<AuthReason, { label: string; title: string; body: string; icon: LucideIcon }> = {
    booking: {
        label: 'Confirm your appointment',
        title: 'One step left',
        body: 'Create a free account to confirm your appointment. This conversation comes with you.',
        icon: CalendarCheck,
    },
    limit: {
        label: "You've reached today's free limit",
        title: "You've reached today's free limit",
        body: 'Create a free account or sign in to keep chatting now, or come back tomorrow. Your conversation will be saved.',
        icon: Clock,
    },
};

export function AuthModal({ onClose, sessionId, reason = 'booking' }: AuthModalProps): ReactElement {
    const copy = COPY[reason];
    const registerUrl = `/register${sessionId ? `?guest_session=${encodeURIComponent(sessionId)}` : ''}`;
    const loginUrl = `/login${sessionId ? `?guest_session=${encodeURIComponent(sessionId)}` : ''}`;

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={copy.label}
            className="fixed inset-0 z-[60] flex items-center justify-center p-4"
        >
            {/* A click beside the card closes it, as the X does. */}
            <button
                type="button"
                aria-label="Close"
                tabIndex={-1}
                className="absolute inset-0 bg-black/60"
                onClick={onClose}
            />
            <div className="relative w-full max-w-md rounded-2xl border border-border bg-card p-8 shadow-md">
                <div className="mb-6 text-center">
                    <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-primary">
                        <copy.icon className="h-8 w-8 text-primary-foreground" aria-hidden="true" />
                    </div>
                    <h3 className="mb-2 text-2xl font-bold text-foreground">{copy.title}</h3>
                    <p className="text-muted-foreground">{copy.body}</p>
                </div>
                <div className="space-y-3">
                    <a
                        href={registerUrl}
                        className="block w-full rounded-xl bg-primary px-6 py-3 text-center font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C]"
                    >
                        Create free account
                    </a>
                    <a
                        href={loginUrl}
                        className="block w-full rounded-xl border border-border bg-muted px-6 py-3 text-center font-semibold text-foreground transition-all hover:bg-muted/80"
                    >
                        Sign in
                    </a>
                    <button
                        type="button"
                        onClick={onClose}
                        className="block w-full rounded-xl px-6 py-3 text-center font-semibold text-muted-foreground transition-all hover:text-foreground"
                    >
                        Continue browsing
                    </button>
                </div>
            </div>
        </div>
    );
}
