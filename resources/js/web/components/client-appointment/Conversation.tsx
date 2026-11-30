import { useEffect, useRef, useState, type ReactElement, type RefObject } from 'react';
import { ImagePlus, Loader2, MessageSquare, Send } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardHeader, CardTitle } from '@/components/ui/card';
import { groupMessagesByDay } from '@/lib/chatDateSeparators';
import { cn } from '@/lib/utils';
import { MarkdownText } from '@/utils/parseMarkdown';
import { sendAppointmentMessage } from './requests';
import type { MessageDTO } from './types';
import { PendingPhotos } from '@/web/components/shared/PendingPhotos';

const MAX_PHOTOS = 5;
const FULL_HEIGHT = 'h-[min(calc(100dvh_-_10rem_-_var(--privacy-notice-h,0px)),720px)]';
const FULL_HEIGHT_WIDE = 'lg:h-[min(calc(100dvh_-_10rem_-_var(--privacy-notice-h,0px)),720px)]';

function Bubble({ message, mine }: { message: MessageDTO; mine: boolean }): ReactElement {
    const attachments = message.attachments ?? [];
    return (
        <li className={cn('flex', mine ? 'justify-end' : 'justify-start')}>
            <div
                className={cn(
                    'max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm md:max-w-[70%]',
                    mine ? 'bg-primary text-primary-foreground' : 'bg-muted text-foreground',
                )}
            >
                <MarkdownText
                    text={message.content}
                    className="text-sm leading-relaxed break-words [&_a]:underline [&_strong]:font-semibold"
                />
                {attachments.length > 0 ? (
                    <div className="mt-2 grid grid-cols-3 gap-1">
                        {attachments.map((a) => (
                            <img
                                key={a.id}
                                src={a.thumbnail_url ?? a.url}
                                alt=""
                                className="h-20 w-full rounded object-cover"
                            />
                        ))}
                    </div>
                ) : null}
            </div>
        </li>
    );
}

function Messages({ messages, userId }: { messages: MessageDTO[]; userId: number | undefined }): ReactElement {
    return (
        <ul className="space-y-3 pb-4">
            {groupMessagesByDay(messages).flatMap((group) => [
                <li key={`sep-${group.key}`} className="flex items-center justify-center py-1">
                    <span className="rounded-full bg-muted px-3 py-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                        {group.label}
                    </span>
                </li>,
                ...group.items.map((m) => <Bubble key={m.id} message={m} mine={m.user_id === userId} />),
            ])}
        </ul>
    );
}

interface ComposerProps {
    appointmentId: number;
    proName: string;
    composerRef: RefObject<HTMLTextAreaElement>;
    onSent: (message: MessageDTO) => void;
}

/** The box to write in, with up to five photos. */
function Composer({ appointmentId, proName, composerRef, onSent }: ComposerProps): ReactElement {
    const [text, setText] = useState('');
    const [photos, setPhotos] = useState<File[]>([]);
    const [sending, setSending] = useState(false);
    const empty = !text.trim() && photos.length === 0;

    const send = async (): Promise<void> => {
        if (empty || sending) return;
        setSending(true);
        try {
            const message = await sendAppointmentMessage(appointmentId, text, photos);
            if (!message) {
                toast.error('We couldn’t send your message. Try again.');
                return;
            }
            onSent(message);
            setText('');
            setPhotos([]);
        } finally {
            setSending(false);
        }
    };

    return (
        <div className="border-t border-border bg-card px-3 py-3">
            {photos.length > 0 ? (
                <PendingPhotos
                    files={photos}
                    onRemove={(index) => {
                        setPhotos((p) => p.toSpliced(index, 1));
                    }}
                />
            ) : null}
            <div className="flex items-end gap-2">
                <label
                    className="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg text-muted-foreground hover:bg-muted"
                    aria-label="Attach images"
                >
                    <ImagePlus className="h-5 w-5" />
                    <input
                        type="file"
                        accept="image/*"
                        multiple
                        hidden
                        onChange={(e) => {
                            const files = Array.from(e.target.files ?? []).slice(0, MAX_PHOTOS - photos.length);
                            setPhotos((prev) => [...prev, ...files]);
                            e.target.value = '';
                        }}
                    />
                </label>
                <textarea
                    ref={composerRef}
                    aria-label={`Message ${proName}`}
                    value={text}
                    onChange={(e) => {
                        setText(e.target.value);
                    }}
                    placeholder="Write a message…"
                    rows={1}
                    className="max-h-40 min-h-[40px] flex-1 resize-none rounded-lg border border-border bg-background px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-ring/40"
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' && !e.shiftKey) {
                            e.preventDefault();
                            void send();
                        }
                    }}
                />
                <Button
                    type="button"
                    onClick={() => void send()}
                    disabled={sending || empty}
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

function emptyLine(ended: boolean, completed: boolean, proName: string): string {
    if (ended) return 'No messages.';
    return completed ? `Need anything? Write to ${proName} here.` : `No messages yet. Say hello to ${proName}.`;
}

export default function Conversation({
    initialMessages,
    userId,
    appointmentId,
    proName,
    ended,
    completed,
    composerRef,
}: {
    initialMessages: MessageDTO[];
    userId: number | undefined;
    appointmentId: number;
    proName: string;
    ended: boolean;
    completed: boolean;
    composerRef: RefObject<HTMLTextAreaElement>;
}): ReactElement {
    const [messages, setMessages] = useState(initialMessages);
    const listRef = useRef<HTMLDivElement>(null);

    // Only the message list scrolls to the newest message; moving the window hid the pro, status and price on phones.
    useEffect(() => {
        const list = listRef.current;
        if (list && messages.length > 0) list.scrollTop = list.scrollHeight;
    }, [messages.length]);

    // The screen's height once there is a conversation to scroll; before that, on a phone, only as tall as its one
    // line, and a booking that is over with nothing said is only its line at every width. Less the privacy notice
    // while it shows, so the box to write in stays on the screen.
    const height = messages.length > 0 ? FULL_HEIGHT : ended ? '' : FULL_HEIGHT_WIDE;

    return (
        <Card className={cn('flex flex-col', height)}>
            <CardHeader className="px-6">
                <CardTitle className="text-base">Conversation</CardTitle>
            </CardHeader>
            <div ref={listRef} className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-6">
                {messages.length === 0 ? (
                    <div className="flex flex-col items-center gap-2 py-4 text-center text-muted-foreground">
                        <MessageSquare className="h-6 w-6" />
                        <p className="text-sm text-balance">{emptyLine(ended, completed, proName)}</p>
                    </div>
                ) : (
                    <Messages messages={messages} userId={userId} />
                )}
            </div>
            {ended ? null : (
                <Composer
                    appointmentId={appointmentId}
                    proName={proName}
                    composerRef={composerRef}
                    onSent={(message) => {
                        setMessages((prev) => [...prev, message]);
                    }}
                />
            )}
        </Card>
    );
}
