import { useEffect, useRef, useState, type ReactElement, type RefObject } from 'react';
import { MessageSquare, Send } from 'lucide-react';

interface DemoMessage {
    from: 'user' | 'ai';
    text: string;
}

// The way a booking with Homie really goes: one pro, a price range, the address, a time.
const script: DemoMessage[] = [
    { from: 'user', text: 'I need my gutters cleaned. Two-story house in Biloxi, 39531.' },
    { from: 'ai', text: 'We can do that. Gutter cleaning for a two-story home runs $180 to $220. What’s the address?' },
    { from: 'user', text: '22 Harbor Point. Thursday morning works.' },
    // Homie books a few days out, and texts go only to people who turned them on.
    { from: 'ai', text: 'You’re set for Thursday at 9:00 AM. We’ll let you know when your pro is on the way.' },
];

const prefersStill = (): boolean =>
    typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

interface Frame {
    /** How long after the frame before it this one shows, in ms. */
    wait: number;
    shown: number;
    typing: boolean;
}

/** The script as it plays: Homie types for a moment before each answer, and a beat separates the messages. */
const FRAMES: Frame[] = script.flatMap((msg, i) => {
    const gap = i === 0 ? 400 : 1200;
    return msg.from === 'ai'
        ? [
              { wait: gap, shown: i, typing: true },
              { wait: 900, shown: i + 1, typing: false },
          ]
        : [{ wait: gap, shown: i + 1, typing: false }];
});

/** Plays the script once the demo is on screen: how many messages show, and whether Homie is typing. */
function usePlayback(rootRef: RefObject<HTMLDivElement | null>): { shown: number; typing: boolean } {
    // Someone who asked for less motion gets the whole conversation at once.
    const [frame, setFrame] = useState(() => (prefersStill() ? FRAMES.length : 0));
    const [onScreen, setOnScreen] = useState(false);

    useEffect(() => {
        const node = rootRef.current;
        if (!node) return undefined;
        const obs = new IntersectionObserver(
            (entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    obs.disconnect();
                    setOnScreen(true);
                }
            },
            { threshold: 0.4 },
        );
        obs.observe(node);
        return () => {
            obs.disconnect();
        };
    }, [rootRef]);

    const next = FRAMES[frame];
    useEffect(() => {
        if (!onScreen || !next) return undefined;
        const timer = window.setTimeout(() => {
            setFrame((f) => f + 1);
        }, next.wait);
        return () => {
            window.clearTimeout(timer);
        };
    }, [onScreen, next]);

    const current = FRAMES[frame - 1];
    return { shown: current?.shown ?? 0, typing: current?.typing ?? false };
}

function Bubble({ msg }: { msg: DemoMessage }): ReactElement {
    return (
        <div
            className={msg.from === 'user' ? 'self-end' : 'self-start'}
            aria-live={msg.from === 'ai' ? 'polite' : undefined}
        >
            <div
                className={
                    msg.from === 'user'
                        ? 'max-w-[85%] rounded-2xl bg-foreground px-4 py-2.5 text-sm text-background'
                        : 'max-w-[85%] rounded-2xl bg-muted px-4 py-2.5 text-sm text-foreground'
                }
            >
                {msg.text}
            </div>
        </div>
    );
}

export function ChatDemoInline(): ReactElement {
    const rootRef = useRef<HTMLDivElement | null>(null);
    const { shown, typing } = usePlayback(rootRef);

    return (
        <div ref={rootRef} className="mx-auto max-w-2xl">
            <div className="rounded-3xl border border-border bg-card text-card-foreground shadow-sm">
                <header className="flex items-center gap-3 border-b border-border p-4">
                    <span className="flex h-8 w-8 items-center justify-center rounded-full bg-foreground text-background">
                        <MessageSquare className="h-4 w-4" aria-hidden="true" />
                    </span>
                    <div>
                        <p className="text-sm font-medium text-foreground">Homie</p>
                        <p className="text-xs text-muted-foreground">Hometown Workforce</p>
                    </div>
                </header>

                <div className="flex flex-col gap-3 p-4 sm:p-6">
                    {script.slice(0, shown).map((msg) => (
                        <Bubble key={msg.text} msg={msg} />
                    ))}
                    {typing ? (
                        <div className="self-start" aria-label="Typing">
                            <div className="flex gap-1 rounded-2xl bg-muted px-4 py-3">
                                <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-muted-foreground" />
                                <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-muted-foreground [animation-delay:0.15s]" />
                                <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-muted-foreground [animation-delay:0.3s]" />
                            </div>
                        </div>
                    ) : null}
                </div>

                <footer className="flex items-center gap-3 border-t border-border p-4">
                    <div className="flex-1 rounded-full bg-muted px-4 py-2 text-sm text-muted-foreground">
                        Describe what you need…
                    </div>
                    <span
                        aria-hidden="true"
                        className="flex h-9 w-9 items-center justify-center rounded-full bg-foreground text-background"
                    >
                        <Send className="h-4 w-4" />
                    </span>
                </footer>
            </div>
            <p className="mt-4 text-center text-xs text-muted-foreground">
                Sample conversation.{' '}
                <a href="/" className="font-medium text-foreground underline-offset-4 hover:underline">
                    Try the real chat
                </a>
            </p>
        </div>
    );
}
