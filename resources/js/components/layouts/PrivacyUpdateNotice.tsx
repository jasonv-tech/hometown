import { useLayoutEffect, useRef, useState, type ReactElement } from 'react';
import { IconX } from '@/components/icons';
import { formatDate } from '@/lib/formatters';
import { readSaved, save } from '@/lib/savedChoice';

/**
 * The privacy policy's last change, as its page says: "Last updated" in
 * resources/views/privacy-policy.blade.php. A test keeps the two the same.
 */
const PRIVACY_UPDATED = '2026-09-26';

const SHOWN_FOR_DAYS = 30;
const DISMISSED = `privacy-notice-${PRIVACY_UPDATED}`;

/**
 * The policy promises to tell people in the app when it changes (its section
 * 7). Accounts made before the change see this until they close it, or for a
 * month; one made after it signed up under the new policy.
 */
export function PrivacyUpdateNotice({ user }: { user: { created_at?: string | null } | null }): ReactElement | null {
    const [closed, setClosed] = useState(() => readSaved(DISMISSED) === '1');
    const [now] = useState(Date.now);
    // Midnight where the business is, so the day matches the page's date.
    const changed = new Date(`${PRIVACY_UPDATED}T00:00:00-05:00`).getTime();
    const joined = user?.created_at ? new Date(user.created_at).getTime() : null;
    const shown = !(
        closed ||
        joined === null ||
        Number.isNaN(joined) ||
        joined >= changed ||
        now > changed + SHOWN_FOR_DAYS * 86_400_000
    );
    const boxRef = useRef<HTMLDivElement>(null);
    // Its height, margin included, for a page that fits the screen (a conversation): the notice
    // pushed the box to write in below the fold.
    useLayoutEffect(() => {
        const root = document.documentElement;
        if (!shown || !boxRef.current) return;
        const measure = (): void => {
            root.style.setProperty('--privacy-notice-h', `${String((boxRef.current?.offsetHeight ?? 0) + 16)}px`);
        };
        measure();
        const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(measure);
        observer?.observe(boxRef.current);
        return () => {
            observer?.disconnect();
            root.style.removeProperty('--privacy-notice-h');
        };
    }, [shown]);
    if (!shown) return null;

    const close = (): void => {
        setClosed(true);
        // A private window keeps nothing: it shows again next time.
        save(DISMISSED, '1');
    };

    return (
        <div
            ref={boxRef}
            role="status"
            className="mb-4 flex items-start justify-between gap-3 rounded-lg border border-border bg-muted/40 px-3 py-2.5 text-sm text-foreground"
        >
            <p>
                We updated our privacy policy on{' '}
                {formatDate(`${PRIVACY_UPDATED}T12:00:00-05:00`, { month: 'short', day: 'numeric', year: 'numeric' })}.
                It now says what stays after an account is deleted.{' '}
                <a href="/privacy-policy" className="font-medium text-foreground underline-offset-4 hover:underline">
                    Read it
                </a>
            </p>
            <button
                type="button"
                onClick={close}
                aria-label="Close the privacy notice"
                className="-m-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <IconX size={16} stroke={2} aria-hidden />
            </button>
        </div>
    );
}
