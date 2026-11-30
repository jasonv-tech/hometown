import { useCallback, useEffect, useRef, useState } from 'react';
import { csrfToken } from '@/lib/csrf';
import { useTimers } from './useTimers';

/** Past this, the loader gives way to a welcome even if the thread has not loaded. */
const LOADER_LIMIT_MS = 10000;

interface Pending {
    threadId: string;
    bookingReady: boolean;
}

export interface MigrationArrival {
    pending: Pending | null;
    showMigrationLoader: boolean;
    successMessage: string;
    setShowMigrationLoader: (show: boolean) => void;
    flash: (text: string, forMs?: number) => void;
    clearAfter: (ms: number) => void;
    onMigrated: (threadId: string, bookingReady: boolean) => void;
}

/** The guest chat carried into the account: what arrived, the loader, and the note shown about it. */
export function useMigrationArrival(): MigrationArrival {
    const later = useTimers();
    const [pending, setPending] = useState<Pending | null>(null);
    const [showMigrationLoader, setShowMigrationLoader] = useState(false);
    const [successMessage, setSuccessMessage] = useState('');

    const flash = useCallback(
        (text: string, forMs?: number) => {
            setSuccessMessage(text);
            if (forMs !== undefined) {
                later(() => {
                    setSuccessMessage('');
                }, forMs);
            }
        },
        [later],
    );

    const clearAfter = useCallback(
        (ms: number) => {
            later(() => {
                setSuccessMessage('');
            }, ms);
        },
        [later],
    );

    const onMigrated = useCallback((threadId: string, bookingReady: boolean) => {
        setShowMigrationLoader(true);
        setPending({ threadId, bookingReady });
    }, []);

    return { pending, showMigrationLoader, successMessage, setShowMigrationLoader, flash, clearAfter, onMigrated };
}

/**
 * Confirms the booking the guest chat left ready, as the visitor already said yes before signing in. More in
 * docs/internal/audit/ChatPortalPage.tsx.md.
 */
async function confirmWaitingBooking(threadId: string): Promise<void> {
    await fetch(`/portal/chat/${threadId}/send`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ message: 'Confirm the booking', is_ai_message: true }),
    });
}

async function restore(
    { threadId, bookingReady }: Pending,
    loadMessages: (chatId: string) => Promise<void>,
    flash: MigrationArrival['flash'],
): Promise<void> {
    await loadMessages(threadId);
    if (!bookingReady) {
        flash('Your conversation has been restored.');
        return;
    }
    flash('Confirming your booking…');
    try {
        await confirmWaitingBooking(threadId);
        // The reload brings the assistant's confirmation and, with the booking, the success modal.
        await loadMessages(threadId);
        flash('Your appointment is confirmed!');
    } catch {
        flash('Your booking is ready! Type "Confirm" to finalize.');
    }
}

/** Opens the carried-over thread once, a moment after arrival, and says how it went. */
export function useMigrationRestore(arrival: MigrationArrival, loadMessages: (chatId: string) => Promise<void>): void {
    const later = useTimers();
    const startedRef = useRef(false);
    const settledRef = useRef(false);
    const { pending, flash, clearAfter, setShowMigrationLoader } = arrival;

    const finish = useCallback(() => {
        settledRef.current = true;
        setShowMigrationLoader(false);
        clearAfter(8000);
    }, [clearAfter, setShowMigrationLoader]);

    useEffect(() => {
        if (!pending || startedRef.current) return;
        startedRef.current = true;
        later(() => {
            if (settledRef.current) return;
            setShowMigrationLoader(false);
            flash('Welcome back! You can start a new conversation.', 5000);
        }, LOADER_LIMIT_MS);
        const opened = (): void => {
            flash('Welcome back! You can continue chatting.');
        };
        later(() => {
            restore(pending, loadMessages, flash).catch(opened).finally(finish);
        }, 1500);
    }, [pending, loadMessages, flash, finish, later, setShowMigrationLoader]);
}
