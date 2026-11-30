import { Fragment, type ReactElement } from 'react';
import { ArrowLeft, Bot, Loader2, MessageSquare } from 'lucide-react';
import InfoNudgeCard from '@/components/chat/InfoNudgeCard';
import InfoRequestForm, { type InfoRequestPayload } from '@/components/chat/InfoRequestForm';
import TimeSlotBooker from '@/components/chat/TimeSlotBooker';
import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { groupMessagesByDay } from '@/lib/chatDateSeparators';
import MessageBubble, { TypingBubble } from './MessageBubble';
import { ThreadAvatar } from './ThreadList';
import type { AiCards, Message, ThreadLite } from './types';

export function NoThreadOpen(): ReactElement {
    return (
        <div className="flex flex-1 flex-col items-center justify-center gap-2 p-6 text-center">
            <div className="rounded-full bg-muted p-3">
                <MessageSquare className="h-6 w-6 text-foreground" />
            </div>
            <p className="text-base font-semibold text-foreground">Pick a conversation</p>
            <p className="text-sm text-muted-foreground">Or start a new conversation with Homie.</p>
        </div>
    );
}

export function ThreadHeader({ thread, onBack }: { thread: ThreadLite; onBack: () => void }): ReactElement {
    return (
        <div className="flex h-16 shrink-0 items-center gap-3 border-b border-border bg-card px-4">
            <button
                type="button"
                onClick={onBack}
                className="rounded-lg p-1.5 text-muted-foreground hover:bg-muted lg:hidden"
                aria-label="Back to threads"
            >
                <ArrowLeft className="h-4 w-4" />
            </button>
            <ThreadAvatar thread={thread} large />
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                    <p className="truncate text-sm font-semibold text-foreground">{thread.chat_name}</p>
                    {/* The portal's status colors, as on the appointment's page. */}
                    {thread.appointment && <StatusBadge status={thread.appointment.status} size="sm" />}
                </div>
                <p className="truncate text-xs text-muted-foreground">
                    {thread.is_ai_chat
                        ? 'Homie, from Hometown Workforce'
                        : (thread.appointment?.service_type ?? 'Service conversation')}
                </p>
            </div>
            {thread.appointment_id ? (
                <Button asChild variant="outline" size="sm">
                    <a href={`/portal/client/appointments/${String(thread.appointment_id)}`}>Details</a>
                </Button>
            ) : null}
        </div>
    );
}

/** The customer's answers as one message the assistant can read: "label: value · label: value". */
function answersText(request: InfoRequestPayload, values: Record<string, string | undefined>): string {
    return (request.fields ?? [])
        .flatMap((f) => {
            const v = (values[f.key] ?? '').trim();
            return v ? [`${f.label}: ${v}`] : [];
        })
        .join(' · ');
}

function Cards({
    cards,
    sending,
    onSlot,
    onAnswers,
}: {
    cards: AiCards;
    sending: boolean;
    onSlot: (label: string) => void;
    onAnswers: (text: string) => void;
}): ReactElement {
    const { proposedTimes, infoRequest, infoNudge } = cards;
    return (
        <>
            {proposedTimes && proposedTimes.length > 0 && !cards.schedulingComplete && (
                <li>
                    <TimeSlotBooker
                        times={proposedTimes}
                        contractor={cards.selectedContractor}
                        onSelect={(slot) => {
                            onSlot(slot.time_label);
                        }}
                        isLoading={sending}
                    />
                </li>
            )}
            {infoRequest && (
                <li>
                    <InfoRequestForm
                        request={infoRequest}
                        isLoading={sending}
                        onSubmit={(values) => {
                            const text = answersText(infoRequest, values);
                            if (text) onAnswers(text);
                        }}
                    />
                </li>
            )}
            {infoNudge && (
                <li>
                    <InfoNudgeCard nudge={infoNudge} />
                </li>
            )}
        </>
    );
}

export interface ConversationProps {
    thread: ThreadLite;
    messages: Message[];
    loading: boolean;
    aiThinking: boolean;
    cards: AiCards;
    sending: boolean;
    ownId: number;
    onHometownClick: () => void;
    onSlot: (label: string) => void;
    onAnswers: (text: string) => void;
}

/** The messages, day by day, then whatever the assistant put under them. System notes are never shown. */
export function Conversation(props: ConversationProps): ReactElement {
    const { thread, messages } = props;
    if (props.loading) {
        return (
            <div className="flex items-center justify-center gap-2 py-4 text-sm text-muted-foreground">
                <Loader2 className="h-4 w-4 animate-spin" />
                Loading…
            </div>
        );
    }
    if (messages.length === 0) {
        return (
            <div className="flex flex-col items-center gap-2 py-4 text-center text-muted-foreground">
                <Bot className="h-8 w-8" />
                <p className="text-sm font-medium text-foreground">Say hello</p>
                <p className="text-xs">
                    {thread.is_ai_chat
                        ? 'Describe what you need. Example: "My kitchen sink leaks."'
                        : 'Send your first message to start the conversation.'}
                </p>
            </div>
        );
    }
    return (
        <ul className="space-y-3">
            {groupMessagesByDay(messages.filter((m) => m.role !== 'system')).map((group) => (
                <Fragment key={group.key}>
                    <li className="flex items-center justify-center py-1">
                        <span className="rounded-full bg-muted px-3 py-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                            {group.label}
                        </span>
                    </li>
                    {group.items.map((m) => (
                        <MessageBubble key={m.id} msg={m} ownId={props.ownId} onHometownClick={props.onHometownClick} />
                    ))}
                </Fragment>
            ))}
            {props.aiThinking && <TypingBubble />}
            <Cards cards={props.cards} sending={props.sending} onSlot={props.onSlot} onAnswers={props.onAnswers} />
        </ul>
    );
}
