import type { ReactElement, ReactNode } from 'react';
import { Star } from 'lucide-react';

/** Homie's line at the top of a screen, as a speech bubble, with an optional note under it. */
export default function HomieSays({ children, note }: { children: ReactNode; note?: ReactNode }): ReactElement {
    return (
        <div className="mb-6 flex items-start space-x-4">
            <div className="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-portal-accent">
                <Star className="h-6 w-6 text-portal-accent-fg" />
            </div>
            <div className="flex-1 rounded-xl rounded-tl-none border border-border bg-card p-6 shadow-sm">
                <p className="text-lg text-foreground">{children}</p>
                {note}
            </div>
        </div>
    );
}

export function Loading(): ReactElement {
    return (
        <div className="flex min-h-screen items-center justify-center">
            <div className="text-foreground">Loading…</div>
        </div>
    );
}

export function ScreenError({ message }: { message: string }): ReactElement | null {
    if (!message) return null;
    return <div className="mb-6 rounded-xl border border-red-500/20 bg-red-500/10 p-4 text-red-400">{message}</div>;
}

export function SkillTitle({ icon, name, specialty }: { icon: string; name: string; specialty: string }): ReactElement {
    return (
        <div>
            <p className="flex items-center space-x-2 text-lg font-semibold text-foreground">
                <span>{icon}</span>
                <span>{name}</span>
            </p>
            <p className="text-xs tracking-wide text-muted-foreground uppercase">{specialty}</p>
        </div>
    );
}
