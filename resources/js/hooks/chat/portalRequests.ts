import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';
import type { ChatListReply, PortalMessagesReply, PortalSendReply } from './types';

export async function fetchThread(chatId: number | string): Promise<PortalMessagesReply | null> {
    const response = await fetch(`/portal/chat/${String(chatId)}/messages`);

    return response.ok ? readJson<PortalMessagesReply>(response) : null;
}

export async function fetchChatList(): Promise<ChatListReply | null> {
    const response = await fetch('/portal/chat/list');

    return response.ok ? readJson<ChatListReply>(response) : null;
}

/** A message into a thread: a form when photos go with it, JSON otherwise. `new` opens the thread. */
export function postPortalMessage(
    chatId: number | string,
    message: string,
    isAiChat: boolean,
    images: File[],
): Promise<Response> {
    const url = `/portal/chat/${String(chatId)}/send`;
    if (images.length > 0) {
        const form = new FormData();
        form.append('message', message);
        form.append('is_ai_message', isAiChat ? '1' : '0');
        images.forEach((img) => {
            form.append('images[]', img);
        });

        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken() }, body: form });
    }

    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: JSON.stringify({ message, is_ai_message: isAiChat }),
    });
}

/** What to tell the customer when the server refused the message: its first validation error, or its reason. */
export async function refusalText(response: Response): Promise<string> {
    const fallback = 'We couldn’t send your message. Try again.';
    const data = await readJsonOrNull<PortalSendReply>(response);
    if (!data) return fallback;
    if (response.status !== 422) return data.error ?? data.message ?? fallback;

    const errors = data.errors ?? {};
    const firstField = Object.keys(errors)[0];

    return firstField
        ? (errors[firstField]?.[0] ?? fallback)
        : (data.message ?? 'Image upload failed. Try a smaller JPG/PNG/WebP image.');
}
