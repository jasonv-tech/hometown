import type { ReactElement } from 'react';
import { Bot, Building2, Calendar, PanelLeftOpen } from 'lucide-react';
import type { ChatThread } from '@/hooks/chat/types';

function HistoryButton({ count, onOpen }: { count: number; onOpen: () => void }): ReactElement {
    return (
        <button
            type="button"
            onClick={onOpen}
            className="relative rounded-lg p-2 transition-all hover:bg-card"
            aria-label={`Open chat history${count > 0 ? `, ${String(count)} conversations` : ''}`}
        >
            <PanelLeftOpen className="h-5 w-5" />
            {count > 0 && (
                <span className="absolute -top-0.5 -right-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-primary px-1 text-xs font-semibold text-primary-foreground">
                    {count > 99 ? '99+' : count}
                </span>
            )}
        </button>
    );
}

/** Who this conversation is with, whether they are typing, and the visit it booked. */
export default function ChatHeader({
    chat,
    chatCount,
    isAITyping,
    onOpenHistory,
}: {
    chat: ChatThread | null;
    chatCount: number;
    isAITyping: boolean;
    onOpenHistory: () => void;
}): ReactElement {
    const withAssistant = chat?.is_ai_chat !== false;
    const appointmentId = chat?.appointment_id;
    return (
        <header className="flex h-14 flex-shrink-0 items-center justify-between border-b border-border bg-muted px-4 sm:px-6">
            <div className="flex items-center gap-3">
                <HistoryButton count={chatCount} onOpen={onOpenHistory} />
                <div className="flex items-center gap-2 sm:gap-3">
                    <div className="flex h-8 w-8 items-center justify-center rounded-full bg-primary sm:h-9 sm:w-9">
                        {withAssistant ? (
                            <Bot className="h-4 w-4 text-primary-foreground sm:h-5 sm:w-5" />
                        ) : (
                            <Building2 className="h-4 w-4 text-primary-foreground sm:h-5 sm:w-5" />
                        )}
                    </div>
                    <div>
                        <h2 className="text-sm font-bold">{chat?.chat_name || 'Homie'}</h2>
                        <p className="text-xs text-muted-foreground">
                            {withAssistant && isAITyping ? 'Typing…' : 'Online'}
                        </p>
                    </div>
                </div>
            </div>
            <div className="flex items-center gap-2 sm:gap-4">
                {appointmentId ? (
                    <a
                        href={`/portal/client/appointments/${String(appointmentId)}`}
                        className="hidden items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground transition-all hover:bg-[#D3AA2C] sm:flex"
                    >
                        <Calendar className="h-3.5 w-3.5" />
                        <span className="hidden md:inline">View Appointment</span>
                    </a>
                ) : null}
            </div>
        </header>
    );
}
