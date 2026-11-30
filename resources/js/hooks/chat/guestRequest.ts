import { csrfToken } from '@/lib/csrf';
import type { ChatMessage } from './types';

/** One message from a guest, with what was said before so the model can follow. */
export interface GuestTurn {
    message: string;
    images: File[];
    sessionId: string;
    history: ChatMessage[];
}

/** A guest's message, the same for the stream and for the plain endpoint: a form when photos go with it, JSON otherwise. */
export function postGuestMessage(url: string, accept: string, turn: GuestTurn): Promise<Response> {
    const said = turn.history.map((m) => ({ role: m.role, content: m.content }));
    if (turn.images.length > 0) {
        const form = new FormData();
        form.append('message', turn.message);
        form.append('session_id', turn.sessionId);
        form.append('history', JSON.stringify(said));
        turn.images.forEach((img) => {
            form.append('images[]', img);
        });

        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: accept }, body: form });
    }

    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: accept },
        body: JSON.stringify({ message: turn.message, session_id: turn.sessionId, history: said }),
    });
}
