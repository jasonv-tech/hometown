import type { ReactElement } from 'react';
import React from 'react';
import { ArrowRight, Info, ShieldAlert, Star } from 'lucide-react';

/**
 * Soft deep-link nudge rendered inline in the chat. The AI emits this payload (`action`-agnostic; lives next to
 * `info_request`) when it judges that asking for data via a quick visit to a profile page is friendlier than an inline
 * form. Nothing here is hardcoded, copy, URL, and tone all come from the AI.
 */
export interface InfoNudgePayload {
    headline?: string | null;
    body?: string | null;
    cta_label?: string;
    cta_url: string;
    tone?: 'soft' | 'info' | 'warning';
}

interface Props {
    nudge: InfoNudgePayload;
    /**
     * Optional opt-out of the bounce back: by default `return=` is appended, so the user lands back on the chat after
     * saving the missing info.
     */
    returnPath?: string;
    onClick?: () => void;
}

const toneStyle: Record<
    NonNullable<InfoNudgePayload['tone']>,
    { wrap: string; iconWrap: string; Icon: React.ComponentType<{ className?: string | undefined }> }
> = {
    soft: {
        wrap: 'border-foreground/25 bg-primary/[0.03]',
        iconWrap: 'bg-muted text-foreground',
        Icon: Star,
    },
    info: {
        wrap: 'border-info/30 bg-info/10',
        iconWrap: 'bg-info/15 text-info-ink',
        Icon: Info,
    },
    warning: {
        wrap: 'border-border bg-muted',
        iconWrap: 'bg-muted text-warning-ink',
        Icon: ShieldAlert,
    },
};

export default function InfoNudgeCard({ nudge, returnPath, onClick }: Props): ReactElement | null {
    const tone = nudge.tone ?? 'soft';
    const style = toneStyle[tone];
    const { Icon } = style;

    // Append `return=<currentPath>` if the AI didn't already include one,
    // so the deep-link page can bounce the user back to the chat.
    const href = React.useMemo(() => {
        if (typeof window === 'undefined') return nudge.cta_url;
        try {
            const target = new URL(nudge.cta_url, window.location.origin);
            // Refuse anything that resolves to a different origin.
            if (target.origin !== window.location.origin) return nudge.cta_url;
            if (!target.searchParams.has('return')) {
                const back = returnPath ?? `${window.location.pathname}${window.location.search}`;
                target.searchParams.set('return', back);
            }
            return target.pathname + target.search + target.hash;
        } catch {
            return nudge.cta_url;
        }
    }, [nudge.cta_url, returnPath]);

    if (!nudge.cta_url) return null;

    return (
        <div className="flex justify-start px-2">
            <div className="flex w-full max-w-[95%] items-start gap-2 sm:max-w-3xl sm:gap-3">
                <div
                    className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full ${style.iconWrap} sm:h-10 sm:w-10`}
                >
                    <Icon className="h-4 w-4 sm:h-5 sm:w-5" />
                </div>
                <a
                    href={href}
                    onClick={onClick}
                    className={`group flex-1 rounded-xl border p-3 transition-shadow hover:shadow-md sm:rounded-2xl sm:p-4 ${style.wrap}`}
                >
                    {nudge.headline && (
                        <p className="text-sm font-semibold text-foreground sm:text-base">{nudge.headline}</p>
                    )}
                    {nudge.body && (
                        <p className="mt-1 text-xs leading-relaxed text-muted-foreground sm:text-sm">{nudge.body}</p>
                    )}
                    <span className="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-foreground sm:text-sm">
                        {nudge.cta_label ?? 'Open'}
                        <ArrowRight className="h-3.5 w-3.5 transition-transform" />
                    </span>
                </a>
            </div>
        </div>
    );
}
