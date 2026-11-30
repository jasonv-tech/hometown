import type { ReactElement } from 'react';
import { Clock, History, MessageCircle, Plus, X } from 'lucide-react';
import ChatItemAI from '@/components/chat/ChatItemAI';
import ChatItemAppointment from '@/components/chat/ChatItemAppointment';
import type { EarlyAvailability } from '@/hooks/chat/portalFacts';
import type { ChatThread } from '@/hooks/chat/types';
import type { User } from '@/types/user';
import Avatar from './Avatar';
import ChatListItem from './ChatListItem';

export interface ThreadActions {
    currentId: number | string | undefined;
    isContractor: boolean;
    onPick: (chat: ChatThread) => void;
}

function openInMaps(address: string): void {
    window.open(`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`, '_blank');
}

function ThreadRow({ chat, actions }: { chat: ChatThread; actions: ThreadActions }): ReactElement {
    const isActive = actions.currentId === chat.id;
    const open = (): void => {
        actions.onPick(chat);
    };
    if (chat.appointment_data) {
        const base = actions.isContractor ? '/portal/contractor' : '/portal/client';
        return (
            <ChatItemAppointment
                chat={chat}
                isContractor={actions.isContractor}
                isActive={isActive}
                onClick={open}
                onOpenLocation={openInMaps}
                onOpenDetails={(appointmentId) => {
                    window.location.href = `${base}/appointments/${String(appointmentId)}`;
                }}
            />
        );
    }
    if (chat.is_ai_chat) return <ChatItemAI chat={chat} isActive={isActive} onClick={open} />;
    return <ChatListItem chat={chat} isActive={isActive} onClick={open} />;
}

function NoThreads(): ReactElement {
    return (
        <div className="flex flex-col items-center justify-center px-4 py-12 text-center">
            <div className="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                <MessageCircle className="h-6 w-6 text-muted-foreground" />
            </div>
            <p className="text-sm text-muted-foreground">No conversations yet</p>
            <p className="mt-1 text-xs text-muted-foreground">Start a new chat to get help</p>
        </div>
    );
}

/** Open threads first; jobs that are done or cancelled below, under "Past Appointments". */
function ThreadList({ chats, actions }: { chats: ChatThread[]; actions: ThreadActions }): ReactElement {
    const isPast = (c: ChatThread): boolean => !c.is_ai_chat && Boolean(c.appointment_data?.is_closed);
    const active = chats.filter((c) => !isPast(c));
    const past = chats.filter(isPast);

    return (
        <div className="flex-1 overflow-y-auto">
            {active.length > 0 && (
                <div className="divide-y divide-border/50">
                    {active.map((c) => (
                        <ThreadRow key={c.id} chat={c} actions={actions} />
                    ))}
                </div>
            )}
            {past.length > 0 && (
                <div className="mt-2">
                    <div className="flex items-center gap-2 border-y border-border bg-muted/50 px-4 py-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        <History className="h-3.5 w-3.5" />
                        <span>Past Appointments</span>
                    </div>
                    <div className="divide-y divide-border/50 opacity-80">
                        {past.map((c) => (
                            <ThreadRow key={c.id} chat={c} actions={actions} />
                        ))}
                    </div>
                </div>
            )}
            {chats.length === 0 && <NoThreads />}
        </div>
    );
}

function AvailabilityStrip({ availability }: { availability: EarlyAvailability }): ReactElement {
    const count = availability.contractor_count ?? 0;
    return (
        <div className="border-b border-border bg-green-50 px-4 py-2 dark:bg-green-950/30">
            <div className="flex items-center gap-2 text-green-800 dark:text-green-300">
                <Clock className="h-4 w-4 text-green-600 dark:text-green-400" />
                <span className="text-sm font-medium">
                    {count} contractor{count > 1 ? 's' : ''} available
                    {availability.earliest_time && (
                        <span className="font-normal text-green-700 dark:text-green-400">
                            {' '}
                            &bull; Earliest: {availability.earliest_time}
                        </span>
                    )}
                </span>
            </div>
        </div>
    );
}

function SignedInAs({ user }: { user: User }): ReactElement {
    return (
        <div className="sticky bottom-0 flex-shrink-0 border-t border-border bg-muted/30 p-3">
            <div className="flex items-center gap-3">
                <Avatar name={`${user.first_name} ${user.last_name}`} email={user.email} size="sm" />
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-medium">
                        {user.first_name} {user.last_name}
                    </p>
                    <p className="truncate text-xs text-muted-foreground">{user.email}</p>
                </div>
            </div>
        </div>
    );
}

/** The conversation history, as a panel that slides over the chat. */
export default function ChatSidebar({
    open,
    onClose,
    onNewChat,
    chats,
    actions,
    availability,
    user,
}: {
    open: boolean;
    onClose: () => void;
    onNewChat: () => void;
    chats: ChatThread[];
    actions: ThreadActions;
    availability: EarlyAvailability | null;
    user: User | null;
}): ReactElement {
    return (
        <>
            {open && (
                <button
                    type="button"
                    tabIndex={-1}
                    aria-label="Close sidebar"
                    className="fixed inset-0 z-40 bg-black/40 transition-opacity duration-300"
                    onClick={onClose}
                />
            )}
            <aside
                aria-label="Chat history"
                className={`fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] transform transition-transform duration-300 ease-in-out ${open ? 'translate-x-0' : '-translate-x-full'} flex flex-col overflow-hidden border-r border-border bg-card shadow-xl`}
            >
                <div className="border-b border-border p-4">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="text-base font-semibold text-foreground">Conversations</h2>
                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-lg p-2 transition-all hover:bg-muted"
                            aria-label="Close sidebar"
                        >
                            <X className="h-5 w-5" />
                        </button>
                    </div>
                    <button
                        type="button"
                        onClick={onNewChat}
                        className="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-all hover:bg-[#D3AA2C]"
                    >
                        <Plus className="h-4 w-4" />
                        <span>New Conversation</span>
                    </button>
                </div>
                {actions.currentId !== undefined && (availability?.contractor_count ?? 0) > 0 && availability && (
                    <AvailabilityStrip availability={availability} />
                )}
                <ThreadList chats={chats} actions={actions} />
                {user && <SignedInAs user={user} />}
            </aside>
        </>
    );
}
