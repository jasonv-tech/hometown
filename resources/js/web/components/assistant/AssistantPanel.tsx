import type { FormEvent, ReactElement } from 'react';
import { useEffect, useRef } from 'react';
import { Loader2, MessageSquare, Send, X } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { SUGGESTION_ICON_MAP, type ChatMessage, type SuggestionChip } from './assistantData';
import { RichCardView } from './RichCard';
import type { Assistant } from './useAssistant';

function AssistantMessage({ msg }: { msg: ChatMessage }): ReactElement {
    return (
        <div className="max-w-[92%] space-y-3">
            <div className="flex items-start gap-2">
                <div className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-portal-accent">
                    <MessageSquare className="h-3 w-3 text-portal-accent-fg" />
                </div>
                <p className="text-sm text-foreground">{msg.text}</p>
            </div>
            {msg.cards && msg.cards.length > 0 ? (
                <div className="ml-8 grid gap-2">
                    {msg.cards.map((card, i) => (
                        <div
                            key={`${msg.id}-card-${String(i)}`}
                            className="animate-in fade-in slide-in-from-bottom-2"
                            style={{
                                animationDelay: `${String(i * 60)}ms`,
                                animationDuration: '400ms',
                                animationFillMode: 'backwards',
                            }}
                        >
                            <RichCardView card={card} />
                        </div>
                    ))}
                </div>
            ) : null}
        </div>
    );
}

function Typing(): ReactElement {
    return (
        <div className="mb-4 flex items-start gap-2">
            <div className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-portal-accent">
                <MessageSquare className="h-3 w-3 text-portal-accent-fg" />
            </div>
            <div className="flex items-center gap-1 px-1 py-2">
                <span className="h-2 w-2 animate-bounce rounded-full bg-muted-foreground/40 [animation-delay:0ms]" />
                <span className="h-2 w-2 animate-bounce rounded-full bg-muted-foreground/40 [animation-delay:150ms]" />
                <span className="h-2 w-2 animate-bounce rounded-full bg-muted-foreground/40 [animation-delay:300ms]" />
            </div>
        </div>
    );
}

function Welcome(): ReactElement {
    return (
        <div className="flex flex-col items-center gap-3 py-8 text-center">
            <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-portal-accent-soft">
                <MessageSquare className="h-6 w-6 text-foreground" />
            </div>
            <p className="text-sm font-medium text-foreground">How can I help?</p>
            <p className="max-w-xs text-xs text-muted-foreground">
                Ask about your jobs, schedule, invoices, leads, or anything else about your business.
            </p>
        </div>
    );
}

/** Where to start, before anything is asked. Closed on a phone, the dock is the input alone. */
function Chips({
    suggestions,
    onPick,
}: {
    suggestions: SuggestionChip[];
    onPick: (prompt: string) => void;
}): ReactElement {
    return (
        <div className="border-t border-border">
            {/* Chips past the edge fade out rather than stop at a hard cut. */}
            <div className="flex gap-2 overflow-x-auto [mask-image:linear-gradient(to_right,#000_calc(100%-2.5rem),transparent)] px-4 pt-3 pb-2 [scrollbar-width:none]">
                {suggestions.map((chip, i) => (
                    <button
                        key={chip.label}
                        onClick={() => {
                            onPick(chip.prompt);
                        }}
                        className={cn(
                            'flex shrink-0 items-center gap-1.5 rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium text-muted-foreground transition-all hover:border-foreground/25 hover:bg-muted hover:text-foreground',
                            'animate-in fade-in slide-in-from-bottom-1',
                        )}
                        style={{ animationDelay: `${String(i * 60)}ms`, animationFillMode: 'backwards' }}
                    >
                        {SUGGESTION_ICON_MAP[chip.icon] ?? <MessageSquare className="h-3.5 w-3.5" />}
                        {chip.label}
                    </button>
                ))}
            </div>
        </div>
    );
}

/** The conversation, scrolled to the newest message as it grows. */
function Conversation({ messages, isTyping }: { messages: ChatMessage[]; isTyping: boolean }): ReactElement {
    const chatRef = useRef<HTMLDivElement>(null);
    useEffect(() => {
        if (chatRef.current) chatRef.current.scrollTop = chatRef.current.scrollHeight;
    }, [messages, isTyping]);
    return (
        <div ref={chatRef} className="max-h-[400px] min-h-[200px] overflow-y-auto px-4 py-3">
            {messages.length === 0 && !isTyping ? <Welcome /> : null}
            {messages.map((msg) => (
                <div
                    key={msg.id}
                    className={cn('mb-4', msg.role === 'user' ? 'flex justify-end' : 'flex justify-start')}
                >
                    {msg.role === 'user' ? (
                        <div className="max-w-[85%] rounded-2xl rounded-br-md bg-primary px-4 py-2.5 text-sm text-primary-foreground">
                            {msg.text}
                        </div>
                    ) : (
                        <AssistantMessage msg={msg} />
                    )}
                </div>
            ))}
            {isTyping ? <Typing /> : null}
        </div>
    );
}

function AskForm({
    query,
    setQuery,
    isTyping,
    onSend,
}: {
    query: string;
    setQuery: (q: string) => void;
    isTyping: boolean;
    onSend: () => void;
}): ReactElement {
    const inputRef = useRef<HTMLInputElement>(null);
    useEffect(() => {
        inputRef.current?.focus();
    }, []);
    const handleSubmit = (e: FormEvent): void => {
        e.preventDefault();
        onSend();
    };
    return (
        <form onSubmit={handleSubmit} className="flex items-center gap-2 border-t border-border px-4 py-3">
            <input
                ref={inputRef}
                type="text"
                value={query}
                onChange={(e) => {
                    setQuery(e.target.value);
                }}
                placeholder="Ask Homie about your business…"
                className="min-w-0 flex-1 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground"
                aria-label="Ask Homie assistant"
            />
            <button
                type="submit"
                disabled={!query.trim() || isTyping}
                className={cn(
                    'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition-all',
                    query.trim() && !isTyping
                        ? 'bg-primary text-primary-foreground hover:bg-[#D3AA2C]'
                        : 'text-muted-foreground',
                )}
                aria-label="Send message"
            >
                {isTyping ? <Loader2 className="h-4 w-4 animate-spin" /> : <Send className="h-4 w-4" />}
            </button>
        </form>
    );
}

export function AssistantPanel({
    assistant,
    query,
    setQuery,
    onClose,
}: {
    assistant: Assistant;
    query: string;
    setQuery: (q: string) => void;
    onClose: () => void;
}): ReactElement {
    const { messages, isTyping } = assistant;
    const send = (text: string): void => {
        setQuery('');
        void assistant.send(text);
    };
    return (
        <div className="relative w-[min(440px,calc(100vw-2rem))] overflow-hidden rounded-lg border border-border bg-card shadow-[var(--shadow-pop)]">
            <div className="flex items-center justify-between border-b border-border px-4 py-3">
                <div className="flex items-center gap-2">
                    <div className="flex h-7 w-7 items-center justify-center rounded-md bg-muted">
                        <MessageSquare className="h-3.5 w-3.5 text-foreground" />
                    </div>
                    <span className="text-sm font-semibold text-foreground">Homie</span>
                    <Badge variant="secondary" className="text-[10px]">
                        Beta
                    </Badge>
                </div>
                <button
                    onClick={onClose}
                    className="rounded-lg p-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    aria-label="Close assistant"
                >
                    <X className="h-4 w-4" />
                </button>
            </div>
            <Conversation messages={messages} isTyping={isTyping} />
            {messages.length === 0 ? <Chips suggestions={assistant.suggestions} onPick={send} /> : null}
            <AskForm
                query={query}
                setQuery={setQuery}
                isTyping={isTyping}
                onSend={() => {
                    send(query);
                }}
            />
        </div>
    );
}
