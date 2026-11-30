import type { ReactElement } from 'react';
import { Network, Check, MapPin } from 'lucide-react';
import { Reveal } from '@/components/shared/Reveal';

const bullets: string[] = [
    'Pass jobs you can’t take to a pro nearby',
    'Note the commission you agree on for each one',
    'Only pros our team has approved',
    'Keep a list of pros you trust',
];

const pseudoMessages: { from: 'mike' | 'reply' | 'system'; text: string }[] = [
    { from: 'mike', text: 'Hey Mike, got a water heater install Tuesday in Biloxi 39531. Can’t take it. $480 job.' },
    { from: 'reply', text: 'I got it. Headed out. Thanks for the pass!' },
    { from: 'system', text: 'Referral sent · 10% commission noted' },
];

const MESSAGE_CLASS = {
    system: 'rounded-md bg-emerald-500/10 px-3 py-2 text-emerald-700 dark:text-emerald-300',
    mike: 'rounded-md bg-muted px-3 py-2 text-foreground',
    reply: 'ml-6 rounded-md bg-foreground px-3 py-2 text-background',
};

function NetworkCopy(): ReactElement {
    return (
        <Reveal>
            <div>
                <span className="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3 py-1 text-xs font-semibold tracking-wider text-foreground uppercase">
                    <Network className="h-3.5 w-3.5" aria-hidden="true" />
                    The contractor network
                </span>

                <h2
                    id="network-title"
                    className="mt-5 text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                >
                    A network of pros who pass work to each other.
                </h2>

                <p className="mt-5 text-lg leading-7 text-muted-foreground">
                    We're helping each other succeed by referring jobs. Pass overflow to vetted pros nearby. Receive
                    their overflow. Earn commission. Build a real trade circle.
                </p>

                <ul className="mt-8 space-y-3">
                    {bullets.map((b) => (
                        <li key={b} className="flex items-start gap-3 text-sm text-foreground">
                            <span className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-foreground text-background">
                                <Check className="h-3 w-3" aria-hidden="true" />
                            </span>
                            {b}
                        </li>
                    ))}
                </ul>

                <a
                    href="/register"
                    className="mt-10 inline-flex items-center gap-2 rounded-full border border-border bg-card px-6 py-3 text-sm font-semibold text-foreground transition-colors hover:bg-muted"
                >
                    Join the network for free
                </a>
            </div>
        </Reveal>
    );
}

/** A map of pros with a pass in progress: what passing a job looks like. */
function NetworkMock(): ReactElement {
    return (
        <Reveal delay={140}>
            <div className="relative">
                {/* Map-like background */}
                <div className="relative h-[460px] overflow-hidden rounded-3xl border border-border bg-card">
                    {/* Grid background */}
                    <div
                        aria-hidden="true"
                        className="absolute inset-0 [background-image:linear-gradient(to_right,var(--border)_1px,transparent_1px),linear-gradient(to_bottom,var(--border)_1px,transparent_1px)] [background-size:36px_36px] opacity-50"
                    />
                    {/* Pulse dots */}
                    <Pin x="22%" y="32%" label="J. Rivera · Plumber" />
                    <Pin x="62%" y="22%" label="M. Brooks · Electrician" />
                    <Pin x="42%" y="64%" label="A. Lopez · HVAC" />
                    <Pin x="78%" y="58%" label="K. Smith · Handyman" />
                    <Pin x="34%" y="84%" label="You" highlight />

                    {/* Connection line */}
                    <svg
                        aria-hidden="true"
                        className="absolute inset-0 h-full w-full"
                        viewBox="0 0 100 100"
                        preserveAspectRatio="none"
                    >
                        <line
                            x1="34"
                            y1="84"
                            x2="62"
                            y2="22"
                            stroke="currentColor"
                            strokeWidth="0.4"
                            strokeDasharray="1,1.5"
                            className="text-foreground/40"
                        />
                    </svg>

                    {/* Floating chat snippet */}
                    <div className="absolute right-4 bottom-4 left-4 rounded-2xl border border-border bg-background p-4 shadow-md sm:right-auto sm:bottom-6 sm:max-w-sm">
                        <p className="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase">
                            Network chat · Pass a job
                        </p>
                        <div className="mt-3 space-y-2 text-xs">
                            {pseudoMessages.map((m) => (
                                <div key={m.text} className={MESSAGE_CLASS[m.from]}>
                                    {m.text}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                <p className="mt-4 text-center text-xs text-muted-foreground">
                    <MapPin className="mr-1 inline h-3 w-3" aria-hidden="true" /> Verified pros nearby, mapped by trade
                    and ZIP
                </p>
            </div>
        </Reveal>
    );
}

export function SocialNetworkSection(): ReactElement {
    return (
        <section className="relative py-20 sm:py-24" id="contractor-network" aria-labelledby="network-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="grid gap-12 lg:grid-cols-2 lg:items-center">
                    <NetworkCopy />
                    <NetworkMock />
                </div>
            </div>
        </section>
    );
}

function Pin({ x, y, label, highlight }: { x: string; y: string; label: string; highlight?: boolean }) {
    return (
        <div className="absolute -translate-x-1/2 -translate-y-1/2" style={{ left: x, top: y }}>
            <div className="relative flex flex-col items-center">
                <span
                    className={`inline-flex h-3.5 w-3.5 items-center justify-center rounded-full ring-4 ${
                        highlight ? 'bg-foreground ring-foreground/20' : 'bg-emerald-500 ring-emerald-500/20'
                    }`}
                />
                <span className="mt-1.5 rounded-md bg-background/95 px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap text-foreground shadow-sm">
                    {label}
                </span>
            </div>
        </div>
    );
}
