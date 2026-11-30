import type { ReactElement } from 'react';
import { Activity, Calendar, CreditCard, FileText, Mail, MessageSquare, Zap } from 'lucide-react';
import type { ActivityEntry } from '@/types/crm';

interface ActivityTimelineProps {
    entries: ActivityEntry[];
    maxHeight?: string;
    className?: string;
}

const DOT_COLORS: Record<ActivityEntry['actor_type'], string> = {
    user: 'bg-info',
    ai: 'bg-primary',
    customer: 'bg-success',
    system: 'bg-muted-foreground/40',
};

const ICON_CLASS = 'mt-0.5 h-3.5 w-3.5 shrink-0 text-muted-foreground';

function KindIcon({ kind }: { kind: string }): ReactElement {
    if (kind.includes('quote')) return <FileText className={ICON_CLASS} />;
    if (kind.includes('payment')) return <CreditCard className={ICON_CLASS} />;
    if (kind.includes('appointment') || kind.includes('schedule')) return <Calendar className={ICON_CLASS} />;
    if (kind.includes('sms')) return <MessageSquare className={ICON_CLASS} />;
    if (kind.includes('email')) return <Mail className={ICON_CLASS} />;
    if (kind.startsWith('ai.')) return <Zap className={ICON_CLASS} />;
    return <Activity className={ICON_CLASS} />;
}

function timeAgo(dateString: string): string {
    const now = Date.now();
    const then = new Date(dateString).getTime();
    const seconds = Math.floor((now - then) / 1000);

    if (seconds < 60) return 'just now';

    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${String(minutes)}m ago`;

    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${String(hours)}h ago`;

    const days = Math.floor(hours / 24);
    if (days < 30) return `${String(days)}d ago`;

    const months = Math.floor(days / 30);
    if (months < 12) return `${String(months)}mo ago`;

    const years = Math.floor(months / 12);
    return `${String(years)}y ago`;
}

function Entry({ entry }: { entry: ActivityEntry }): ReactElement {
    const hasPayload = entry.payload && Object.keys(entry.payload).length > 0;
    return (
        <div className="relative pb-4 pl-8">
            <span
                className={`absolute top-1.5 left-1.5 h-3 w-3 rounded-full ring-2 ring-background ${DOT_COLORS[entry.actor_type]}`}
            />
            <p className="flex items-start gap-1.5 text-sm text-foreground">
                <KindIcon kind={entry.kind} />
                <span>{entry.summary}</span>
            </p>
            <div className="mt-0.5 flex items-center gap-2">
                <span className="text-xs text-muted-foreground">{timeAgo(entry.occurred_at)}</span>
                {hasPayload ? <span className="text-xs text-muted-foreground/60">&middot; details</span> : null}
            </div>
        </div>
    );
}

export function ActivityTimeline({ entries, maxHeight, className = '' }: ActivityTimelineProps): ReactElement {
    if (!entries.length) {
        return (
            <div className={`flex items-center justify-center py-8 text-sm text-muted-foreground ${className}`}>
                No activity yet
            </div>
        );
    }

    return (
        <div className={`relative ${className}`} style={maxHeight ? { maxHeight, overflowY: 'auto' } : undefined}>
            {/* Timeline line */}
            <div className="absolute top-0 bottom-0 left-3 w-0.5 bg-border" />

            {entries.map((entry) => (
                <Entry key={entry.id} entry={entry} />
            ))}
        </div>
    );
}
