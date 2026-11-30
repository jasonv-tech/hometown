import type React from 'react';
import { cn } from '@/lib/utils';

const WIDTHS = { narrow: 'max-w-3xl', default: 'max-w-6xl', wide: 'max-w-7xl' } as const;

/** Every section of the public site in one rhythm: the same vertical space and the same column. */
export function Section({
    id,
    labelledBy,
    className,
    width = 'default',
    children,
}: {
    id?: string;
    labelledBy?: string;
    className?: string;
    width?: keyof typeof WIDTHS;
    children: React.ReactNode;
}): React.ReactElement {
    return (
        <section id={id} aria-labelledby={labelledBy} className={cn('relative py-16 sm:py-24', className)}>
            <div className={cn('mx-auto px-4 sm:px-6 lg:px-8', WIDTHS[width])}>{children}</div>
        </section>
    );
}

function Eyebrow({ inverse, children }: { inverse: boolean; children: React.ReactNode }): React.ReactElement {
    return (
        <p
            className={cn(
                'inline-flex items-center gap-2 text-xs font-semibold tracking-[0.18em] uppercase',
                inverse ? 'text-white/70' : 'text-muted-foreground',
            )}
        >
            <span
                className={cn(
                    'h-1.5 w-1.5 rounded-full',
                    inverse ? 'bg-white/70' : 'bg-primary shadow-[0_0_10px_var(--primary)]',
                )}
                aria-hidden
            />
            {children}
        </p>
    );
}

/** One heading pattern for every section (eyebrow, title, lede); "inverse" sits on a dark band. */
export function SectionHeading({
    id,
    eyebrow,
    title,
    lede,
    align = 'center',
    tone = 'default',
    className,
}: {
    id?: string;
    eyebrow?: React.ReactNode;
    title: React.ReactNode;
    lede?: React.ReactNode;
    align?: 'center' | 'left';
    tone?: 'default' | 'inverse';
    className?: string;
}): React.ReactElement {
    const inverse = tone === 'inverse';
    const hasEyebrow = eyebrow !== undefined;
    return (
        <div className={cn('max-w-3xl', align === 'center' && 'mx-auto text-center', className)}>
            {hasEyebrow ? <Eyebrow inverse={inverse}>{eyebrow}</Eyebrow> : null}
            <h2
                id={id}
                className={cn(
                    'text-3xl leading-[1.1] font-semibold tracking-[-0.025em] sm:text-[2.75rem]',
                    hasEyebrow && 'mt-4',
                    inverse ? 'text-white' : 'text-foreground',
                )}
            >
                {title}
            </h2>
            {lede === undefined ? null : (
                <p
                    className={cn(
                        'mt-4 text-base leading-relaxed sm:text-lg',
                        inverse ? 'text-white/75' : 'text-muted-foreground',
                    )}
                >
                    {lede}
                </p>
            )}
        </div>
    );
}
