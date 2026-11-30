import type { ReactElement } from 'react';
import { Bot, ChevronRight } from 'lucide-react';
import type { ChatThread } from '@/hooks/chat/types';
import { lastMessageTime } from './chatTimes';

/** The thread's last words for the list: system notes and empty threads read as an invitation. */
function preview(message: string | null | undefined): string {
    if (!message || message.startsWith('SYSTEM EVENT:')) return 'Start a conversation';
    return message.length > 50 ? message.slice(0, 47) + '...' : message;
}

export default function ChatItemAI({
    chat,
    isActive,
    onClick,
}: {
    chat: ChatThread;
    isActive: boolean;
    onClick: () => void;
}): ReactElement {
    return (
        <button
            type="button"
            onClick={onClick}
            className={`flex w-full cursor-pointer items-center gap-3 px-4 py-3.5 text-left transition-all duration-150 ${
                isActive ? 'border-l-2 border-primary bg-muted' : 'border-l-2 border-transparent hover:bg-muted/60'
            } `}
        >
            <div className="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-full bg-muted shadow-sm">
                <Bot className="h-5 w-5 text-foreground" />
            </div>

            <div className="min-w-0 flex-1">
                <div className="flex items-center justify-between gap-2">
                    <span className="text-sm font-semibold text-foreground">Homie</span>
                    <span className="flex-shrink-0 text-xs text-muted-foreground">
                        {lastMessageTime(chat.last_message_time || chat.updated_at)}
                    </span>
                </div>
                <p className="mt-0.5 truncate text-sm leading-snug text-muted-foreground">
                    {preview(chat.last_message)}
                </p>
            </div>

            <ChevronRight className="h-4 w-4 flex-shrink-0 text-muted-foreground/50" />
        </button>
    );
}
