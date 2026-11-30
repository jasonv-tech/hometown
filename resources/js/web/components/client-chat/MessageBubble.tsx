import type { ReactElement } from 'react';
import { MessageSquare } from 'lucide-react';
import { cn } from '@/lib/utils';
import { MarkdownText } from '@/utils/parseMarkdown';
import type { Message } from './types';

function HomieLabel(): ReactElement {
    return (
        <div className="mb-0.5 flex items-center gap-1 text-[11px] font-medium tracking-wider text-foreground uppercase">
            <MessageSquare className="h-3 w-3" /> Homie
        </div>
    );
}

export function TypingBubble(): ReactElement {
    return (
        <li className="flex justify-start" aria-live="polite">
            <div className="flex items-center gap-2 rounded-2xl bg-muted px-3.5 py-2 text-sm text-foreground">
                <div className="flex items-center gap-1 text-[11px] font-medium tracking-wider text-foreground uppercase">
                    <MessageSquare className="h-3 w-3" /> Homie
                </div>
                <div className="flex items-end gap-1">
                    <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-primary [animation-delay:-0.3s]" />
                    <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-primary [animation-delay:-0.15s]" />
                    <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-primary" />
                </div>
            </div>
        </li>
    );
}

/** One message: the customer's on the right in the brand color, everyone else's on the left. */
export default function MessageBubble({
    msg,
    ownId,
    onHometownClick,
}: {
    msg: Message;
    ownId: number;
    onHometownClick: () => void;
}): ReactElement {
    const mine = (msg.user_id ?? -1) === ownId && msg.role === 'user';
    const isAi = msg.role === 'assistant' || msg.user_id === null;
    const attachments = msg.attachments ?? [];
    return (
        <li className={cn('flex', mine ? 'justify-end' : 'justify-start')}>
            <div
                className={cn(
                    'max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm md:max-w-[70%]',
                    // The theme's own pairs, which hold their contrast in light and dark.
                    mine ? 'bg-primary text-primary-foreground' : 'bg-muted text-foreground',
                )}
            >
                {isAi && <HomieLabel />}
                <MarkdownText
                    text={msg.content}
                    className="text-sm leading-relaxed break-words [&_a]:underline [&_strong]:font-semibold"
                    onHometownClick={isAi ? onHometownClick : undefined}
                />
                {attachments.length > 0 && (
                    <div className="mt-2 grid grid-cols-3 gap-1">
                        {attachments.map((a) => (
                            <img
                                key={a.id}
                                src={a.thumbnail_url ?? a.url}
                                className="h-20 w-full rounded object-cover"
                                alt=""
                            />
                        ))}
                    </div>
                )}
            </div>
        </li>
    );
}
