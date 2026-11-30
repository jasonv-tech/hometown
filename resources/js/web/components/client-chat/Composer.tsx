import type { ChangeEvent, ReactElement, RefObject } from 'react';
import { ImagePlus, Loader2, Send } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { ClientSend } from './useClientSend';
import { PendingPhotos } from '@/web/components/shared/PendingPhotos';

const MAX_IMAGES = 5;

/** The message box, with up to five photos. Enter sends; Shift+Enter starts a new line. */
export default function Composer({
    sender,
    inputRef,
    withAssistant,
}: {
    sender: ClientSend;
    inputRef: RefObject<HTMLTextAreaElement>;
    withAssistant: boolean;
}): ReactElement {
    const { composer, pendingImages, sending } = sender;
    const pick = (e: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(e.target.files ?? []).slice(0, MAX_IMAGES - pendingImages.length);
        sender.setPendingImages((prev) => [...prev, ...files]);
        e.target.value = '';
    };
    return (
        <div className="shrink-0 border-t border-border bg-card px-3 py-3">
            {pendingImages.length > 0 && (
                <PendingPhotos
                    files={pendingImages}
                    onRemove={(index) => {
                        sender.setPendingImages((p) => p.toSpliced(index, 1));
                    }}
                />
            )}
            <div className="flex items-end gap-2">
                <label
                    className="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg text-muted-foreground hover:bg-muted"
                    aria-label="Attach images"
                >
                    <ImagePlus className="h-5 w-5" />
                    <input type="file" accept="image/*" multiple hidden onChange={pick} />
                </label>
                <textarea
                    ref={inputRef}
                    aria-label="Message"
                    value={composer}
                    onChange={(e) => {
                        sender.setComposer(e.target.value);
                    }}
                    placeholder={withAssistant ? 'Describe what you need…' : 'Write a message…'}
                    rows={1}
                    className="max-h-40 min-h-[40px] flex-1 resize-none rounded-lg border border-border bg-background px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-ring/40"
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' && !e.shiftKey) {
                            e.preventDefault();
                            void sender.send();
                        }
                    }}
                />
                <Button
                    type="button"
                    onClick={() => void sender.send()}
                    disabled={sending || (!composer.trim() && pendingImages.length === 0)}
                    size="icon"
                    className="size-10 shrink-0"
                    aria-label="Send"
                >
                    {sending ? <Loader2 className="h-4 w-4 animate-spin" /> : <Send className="h-4 w-4" />}
                </Button>
            </div>
        </div>
    );
}
