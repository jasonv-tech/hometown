import type { ReactElement } from 'react';
import { useCallback, useRef, useState } from 'react';
import { MessageSquare } from 'lucide-react';
import { cn } from '@/lib/utils';
import { useToastsAbove } from '@/components/shared/PortalToaster';
import { AssistantPanel } from '@/web/components/assistant/AssistantPanel';
import { useAssistant, useClosesOutside, usePromptEvents } from '@/web/components/assistant/useAssistant';

/**
 * Closed, the assistant is one button docked at the bottom right, clear of the page's content; open, it is a panel
 * above that corner, as a CRM's assistant opens.
 */
export function AiAssistantBar({ className }: { className?: string }): ReactElement {
    const [expanded, setExpanded] = useState(false);
    const [query, setQuery] = useState('');
    const assistant = useAssistant();
    const containerRef = useRef<HTMLDivElement>(null);
    useToastsAbove(containerRef);
    const close = useCallback(() => {
        setExpanded(false);
    }, []);
    useClosesOutside(expanded, close, containerRef);
    usePromptEvents((text) => {
        setExpanded(true);
        setQuery(text);
    }, assistant.send);

    return (
        <div ref={containerRef} className={cn('fixed right-4 bottom-4 z-50', className)}>
            {expanded ? (
                <AssistantPanel assistant={assistant} query={query} setQuery={setQuery} onClose={close} />
            ) : (
                <button
                    type="button"
                    onClick={() => {
                        setExpanded(true);
                    }}
                    className="inline-flex h-10 items-center gap-2 rounded-md border border-border bg-card px-3.5 text-sm font-medium text-foreground shadow-md transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <MessageSquare className="h-4 w-4" />
                    Ask Homie
                </button>
            )}
        </div>
    );
}
