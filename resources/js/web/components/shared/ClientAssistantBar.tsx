import type { ReactElement } from 'react';
import React, { useEffect, useRef, useState } from 'react';
import { CalendarClock, Loader2, MessageSquare, Search, Send, Tag, Wrench, X } from 'lucide-react';
import { cn } from '@/lib/utils';
import { useToastsAbove } from '@/components/shared/PortalToaster';

interface ClientAssistantBarProps {
    className?: string;
}

interface ClientPrompt {
    label: string;
    prompt: string;
    icon: React.ReactNode;
}

const CLIENT_PROMPTS: ClientPrompt[] = [
    { label: 'Find a pro', prompt: 'Find a pro for a job at my home', icon: <Search className="h-3.5 w-3.5" /> },
    { label: 'Book a visit', prompt: 'I want to book a visit', icon: <CalendarClock className="h-3.5 w-3.5" /> },
    { label: 'Get a price', prompt: 'How much would a job like mine cost?', icon: <Tag className="h-3.5 w-3.5" /> },
    { label: 'Something broke', prompt: 'Something at my home needs fixing', icon: <Wrench className="h-3.5 w-3.5" /> },
];

function chatUrl(prompt: string) {
    const url = new URL('/portal/chat', window.location.origin);
    url.searchParams.set('new', '1');
    url.searchParams.set('q', prompt.trim());
    return `${url.pathname}${url.search}`;
}

/** A click anywhere else, or Escape, folds the open panel back. The click still reaches what it was meant for. */
function useFoldsAway(
    ref: React.RefObject<HTMLDivElement | null>,
    expanded: boolean,
    setExpanded: (expanded: boolean) => void,
): void {
    useEffect(() => {
        if (!expanded) return;
        const fold = (): void => {
            setExpanded(false);
        };
        const outside = (event: MouseEvent): void => {
            if (ref.current && !ref.current.contains(event.target as Node)) fold();
        };
        const escape = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') fold();
        };
        document.addEventListener('click', outside);
        document.addEventListener('keydown', escape);
        return () => {
            document.removeEventListener('click', outside);
            document.removeEventListener('keydown', escape);
        };
    }, [ref, expanded, setExpanded]);
}

function PanelHeader({ onClose }: { onClose: () => void }): ReactElement {
    return (
        <div className="flex items-center justify-between gap-3 border-b border-border py-2 pr-2 pl-4">
            <div className="flex min-w-0 items-center gap-2">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-portal-accent text-portal-accent-fg">
                    <MessageSquare className="h-4 w-4" />
                </span>
                <div className="min-w-0">
                    <p className="truncate text-sm font-semibold text-foreground">Ask Homie</p>
                    <p className="truncate text-xs text-muted-foreground">Tell Homie what you need done.</p>
                </div>
            </div>
            <button
                type="button"
                onClick={onClose}
                className="flex size-10 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                aria-label="Close"
            >
                <X className="h-4 w-4" />
            </button>
        </div>
    );
}

function Suggestions({ onPick }: { onPick: (prompt: string) => void }): ReactElement {
    return (
        <div className="flex flex-wrap gap-2 px-4 pt-3 pb-2">
            {CLIENT_PROMPTS.map((prompt) => (
                <button
                    key={prompt.label}
                    type="button"
                    onClick={() => {
                        onPick(prompt.prompt);
                    }}
                    className="flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-border bg-background px-3 text-xs font-medium text-muted-foreground transition-colors hover:border-foreground/25 hover:bg-portal-accent-soft/40 hover:text-foreground"
                >
                    {prompt.icon}
                    {prompt.label}
                </button>
            ))}
        </div>
    );
}

function AskForm({
    query,
    onQuery,
    submitting,
    expanded,
    onExpand,
    onSubmit,
}: {
    query: string;
    onQuery: (query: string) => void;
    submitting: boolean;
    expanded: boolean;
    onExpand: (expanded: boolean) => void;
    onSubmit: () => void;
}): ReactElement {
    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
            className="flex items-center gap-2 px-3 py-3 sm:px-4"
        >
            <button
                type="button"
                onClick={() => {
                    onExpand(!expanded);
                }}
                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-portal-accent text-portal-accent-fg transition-opacity hover:opacity-90"
                aria-label="Suggestions"
                aria-expanded={expanded}
            >
                <MessageSquare className="h-4 w-4" />
            </button>
            <input
                type="text"
                value={query}
                onChange={(event) => {
                    onQuery(event.target.value);
                }}
                onFocus={() => {
                    onExpand(true);
                }}
                placeholder="Ask Homie for a pro or a price"
                className="min-w-0 flex-1 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground"
                aria-label="Ask Homie"
            />
            <button
                type="submit"
                disabled={!query.trim() || submitting}
                className={cn(
                    'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl transition-all',
                    query.trim() && !submitting
                        ? 'bg-foreground text-background hover:opacity-90'
                        : 'text-muted-foreground',
                )}
                aria-label="Start chat"
            >
                {submitting ? <Loader2 className="h-4 w-4 animate-spin" /> : <Send className="h-4 w-4" />}
            </button>
        </form>
    );
}

export function ClientAssistantBar({ className }: ClientAssistantBarProps): ReactElement {
    const barRef = useRef<HTMLDivElement>(null);
    useToastsAbove(barRef);
    const [expanded, setExpanded] = useState(false);
    const [query, setQuery] = useState('');
    const [submitting, setSubmitting] = useState(false);

    useFoldsAway(barRef, expanded, setExpanded);

    const submitPrompt = (prompt: string): void => {
        const cleanPrompt = prompt.trim();
        if (!cleanPrompt || submitting) return;
        setSubmitting(true);
        window.location.assign(chatUrl(cleanPrompt));
    };

    return (
        <>
            {/* The page dims behind the open panel on a phone, where it covers most of the screen. */}
            {expanded ? <div aria-hidden className="fixed inset-0 z-40 bg-black/20 sm:hidden" /> : null}

            {/* Centered on the content column: past lg the 15rem sidebar moves its middle 7.5rem right. */}
            <div
                ref={barRef}
                className={cn(
                    'pointer-events-none fixed bottom-4 left-1/2 z-50 w-[calc(100vw-1rem)] max-w-[620px] -translate-x-1/2 px-2 sm:bottom-6 sm:px-0 lg:left-[calc(50%+7.5rem)] lg:w-[calc(100vw-17rem)]',
                    className,
                )}
            >
                {/* On a phone the bar would sit over the page, so a round button stands in for it until tapped. */}
                <button
                    type="button"
                    onClick={() => {
                        setExpanded(true);
                    }}
                    className={cn(
                        'pointer-events-auto ml-auto flex size-12 items-center justify-center rounded-full bg-portal-accent text-portal-accent-fg shadow-xl transition-opacity hover:opacity-90 sm:hidden',
                        expanded && 'hidden',
                    )}
                    aria-label="Ask Homie"
                >
                    <MessageSquare className="h-5 w-5" />
                </button>

                <div
                    className={cn(
                        'pointer-events-auto overflow-hidden rounded-2xl border border-border bg-card shadow-md transition-all',
                        expanded ? 'ring-1 ring-portal-accent/20' : 'hidden sm:block',
                    )}
                >
                    {expanded ? (
                        <>
                            <PanelHeader
                                onClose={() => {
                                    setExpanded(false);
                                }}
                            />
                            <Suggestions onPick={submitPrompt} />
                        </>
                    ) : null}

                    <AskForm
                        query={query}
                        onQuery={setQuery}
                        submitting={submitting}
                        expanded={expanded}
                        onExpand={setExpanded}
                        onSubmit={() => {
                            submitPrompt(query);
                        }}
                    />
                </div>
            </div>
        </>
    );
}
