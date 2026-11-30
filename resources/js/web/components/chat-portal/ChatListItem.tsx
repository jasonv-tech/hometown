import type { ReactElement } from 'react';
import { Bot, Calendar, ChevronRight } from 'lucide-react';
import type { ChatThread } from '@/hooks/chat/types';
import { pressable } from '@/lib/pressable';
import Avatar from './Avatar';

const DAY_MS = 1000 * 60 * 60 * 24;

/** The time today, "Yesterday", the weekday within a week, or the date. */
function listTime(dateString: string | null | undefined): string {
    if (!dateString) return '';
    const date = new Date(dateString);
    const diffDays = Math.floor((Date.now() - date.getTime()) / DAY_MS);
    if (diffDays === 0) return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    if (diffDays === 1) return 'Yesterday';
    if (diffDays < 7) return date.toLocaleDateString('en-US', { weekday: 'short' });
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

/** A thread that is neither the assistant nor a job: a plain conversation. */
export default function ChatListItem({
    chat,
    isActive,
    onClick,
}: {
    chat: ChatThread;
    isActive: boolean;
    onClick: () => void;
}): ReactElement {
    return (
        <div
            {...pressable(onClick)}
            className={`mx-2 cursor-pointer rounded-lg px-3 py-2.5 transition-all ${isActive ? 'border-l-2 border-primary bg-muted' : 'border-l-2 border-transparent hover:bg-muted'}`}
        >
            <div className="flex items-center gap-3">
                {chat.chat_type === 'ai' ? (
                    <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-primary">
                        <Bot className="h-4 w-4 text-primary-foreground" />
                    </div>
                ) : (
                    <Avatar name={chat.chat_name ?? ''} size="sm" className="flex-shrink-0" />
                )}
                <div className="min-w-0 flex-1">
                    <div className="flex items-center justify-between gap-2">
                        <span className={`truncate text-sm ${isActive ? 'font-semibold' : 'font-medium'}`}>
                            {chat.chat_name ?? 'New Conversation'}
                        </span>
                        <span className="flex-shrink-0 text-xs text-muted-foreground">
                            {listTime(chat.last_message_time)}
                        </span>
                    </div>
                    <p className="mt-0.5 truncate text-xs text-muted-foreground">
                        {chat.last_message ?? 'No messages yet'}
                    </p>
                </div>
            </div>
            {chat.appointment_id ? (
                <a
                    href={`/portal/client/appointments/${String(chat.appointment_id)}`}
                    onClick={(e) => {
                        e.stopPropagation();
                    }}
                    className="mt-2 ml-12 flex items-center gap-1.5 text-xs font-medium text-foreground transition-all hover:text-foreground/80"
                >
                    <Calendar className="h-3 w-3" />
                    <span>View Appointment</span>
                    <ChevronRight className="h-3 w-3" />
                </a>
            ) : null}
        </div>
    );
}
