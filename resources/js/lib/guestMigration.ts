import { csrfToken } from '@/lib/csrf';
import { readJson } from '@/lib/json';
import { forget, readSaved, save } from '@/lib/savedChoice';

interface Migrated {
    thread_id: string;
    booking_ready?: boolean;
}

/** A link may carry the guest session (?guest_session=), as a backup for the one kept in storage. */
export function keepGuestSessionFromLink(): void {
    const fromLink = new URLSearchParams(window.location.search).get('guest_session');
    if (fromLink) {
        save('wf_guest_session_id', fromLink);
        save('wf_guest_needs_migration', '1');
    }
}

/** Moves the guest chat into the account and leaves the thread for the portal chat to open. */
async function migrate(sessionId: string): Promise<boolean> {
    try {
        const response = await fetch('/api/chats/migrate-session', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ session_id: sessionId }),
        });
        if (!response.ok) return false;
        const data = await readJson<Migrated>(response);
        forget('wf_guest_session_id');
        sessionStorage.setItem('wf_migrated_thread_id', data.thread_id);
        if (data.booking_ready) sessionStorage.setItem('wf_booking_ready', '1');
        return true;
    } catch {
        return false;
    }
}

/**
 * After signing in or up: carries a waiting guest chat into the account. True when it moved, so the visitor goes on
 * with it in the portal chat; `onStart` runs only when there is one to move.
 */
export async function carryGuestChat(onStart: () => void): Promise<boolean> {
    const sessionId = readSaved('wf_guest_session_id');
    const waiting = readSaved('wf_guest_needs_migration') === '1';
    if (!waiting) return false;
    if (!sessionId) {
        forget('wf_guest_needs_migration');
        return false;
    }
    onStart();
    const migrated = await migrate(sessionId);
    forget('wf_guest_needs_migration');
    return migrated;
}

/** Sends the visitor on with the chat they started as a guest. */
export function continueInPortalChat(): void {
    sessionStorage.setItem('wf_continue_chat', '1');
    window.location.href = '/portal/chat';
}
