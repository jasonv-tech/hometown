/**
 * Reads a response's server-sent events one block at a time until the stream ends or `onEvent` returns true for the
 * last one. The connection is then let go: some setups (the PHP dev server, certain proxies) keep it open after the
 * last write.
 */
export async function eachEvent(body: ReadableStream<Uint8Array>, onEvent: (raw: string) => boolean): Promise<void> {
    const reader = body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';
    for (;;) {
        const { done, value } = await reader.read();
        if (done) return;
        buffer += decoder.decode(value, { stream: true });
        const events = buffer.split('\n\n');
        buffer = events.pop() ?? '';
        if (events.some(onEvent)) {
            reader.cancel().catch(() => undefined);
            return;
        }
    }
}
