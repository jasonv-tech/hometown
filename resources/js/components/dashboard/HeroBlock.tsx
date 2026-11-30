import React from 'react';
import { Button } from '@/components/ui/button';

export interface HeroAction {
    label: string;
    href?: string;
    onClick?: () => void;
    variant?: 'primary' | 'outline';
    icon?: React.ReactNode;
}

interface Props {
    /** The page's name; "Overview" unless the page says otherwise. */
    title?: string;
    /** Custom subtitle. When omitted, falls back to a quiet "here's what's happening" line. */
    subtitle?: React.ReactNode;
    /** Up to 3 CTAs, first is primary by default, rest are outline. */
    actions: HeroAction[];
    /** Bento span. Defaults to full width, but dashboards can pair it with the AI brief. */
    col?: { base?: 6 | 12; md?: 6 | 12; lg?: 6 | 7 | 8 | 12; xl?: 6 | 7 | 8 | 12 };
}

/**
 * The top of the pro's and the customer's home, as a CRM's overview starts: the page's name, the
 * date and a line on the day, with up to three actions on the right. No greeting, no card.
 */
export function HeroBlock({ title = 'Overview', subtitle, actions }: Props): React.ReactElement {
    const [today] = React.useState(() =>
        new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'long', day: 'numeric' }).format(new Date()),
    );
    return (
        <div className="col-span-12 flex flex-col gap-3 pb-2 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0">
                <p className="text-[13px] font-medium text-muted-foreground">{today}</p>
                <h1 className="font-display text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-[28px] sm:leading-9">
                    {title}
                </h1>
                {subtitle ? <p className="mt-1 text-sm text-muted-foreground">{subtitle}</p> : null}
            </div>
            {/* On a phone the actions stack at full width. */}
            <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                {actions.map((a, i) => {
                    const variant = a.variant ?? (i === 0 ? 'primary' : 'outline');
                    const className = 'h-10 w-full gap-1.5 sm:h-8 sm:w-auto';
                    if (a.onClick) {
                        return (
                            <Button
                                key={a.label}
                                type="button"
                                size="sm"
                                variant={variant === 'primary' ? 'default' : 'outline'}
                                className={className}
                                onClick={a.onClick}
                            >
                                {a.icon}
                                {a.label}
                            </Button>
                        );
                    }
                    return (
                        <Button
                            key={a.label}
                            asChild
                            size="sm"
                            variant={variant === 'primary' ? 'default' : 'outline'}
                            className={className}
                        >
                            <a href={a.href}>
                                {a.icon}
                                {a.label}
                            </a>
                        </Button>
                    );
                })}
            </div>
        </div>
    );
}
