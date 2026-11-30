import type { ReactElement } from 'react';
import React from 'react';
import { CheckCircle2, Circle, ArrowRight, ChevronDown } from 'lucide-react';
import { cn } from '@/lib/utils';

// Badge

type BadgeTone = 'neutral' | 'warning' | 'info';

function Badge({ children, tone = 'neutral' }: { children: React.ReactNode; tone?: BadgeTone }) {
    const toneClasses: Record<BadgeTone, string> = {
        warning: 'bg-muted text-orange-700 border-border dark:bg-amber-950 dark:text-amber-300 dark:border-amber-800',
        info: 'bg-muted text-foreground border-foreground/25',
        neutral: 'bg-muted text-muted-foreground border-border',
    };

    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold',
                toneClasses[tone],
            )}
        >
            {children}
        </span>
    );
}

// StepCard

export function StepCard({
    num,
    icon,
    title,
    children,
    href,
    hrefLabel,
}: {
    num: number;
    icon: React.ReactNode;
    title: string;
    children?: React.ReactNode;
    href?: string;
    hrefLabel?: string;
}): ReactElement {
    return (
        <div className="rounded-xl border border-border bg-card p-6">
            <div className="flex items-start justify-between gap-4">
                <div className="flex items-start gap-4">
                    <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-border bg-muted">
                        {icon}
                    </div>
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge tone="info">Step {num}</Badge>
                            <p className="font-semibold text-foreground">{title}</p>
                        </div>
                        {children ? <div className="mt-2 text-sm text-muted-foreground">{children}</div> : null}
                    </div>
                </div>
                {href && (
                    <a
                        className="hidden items-center gap-1 text-sm font-semibold whitespace-nowrap text-foreground hover:text-foreground/80 sm:inline-flex"
                        href={href}
                    >
                        {hrefLabel || 'Open'} <ArrowRight className="h-4 w-4" />
                    </a>
                )}
            </div>
            {/* On a phone the link goes under the step, where the text leaves it room. */}
            {href && (
                <a
                    className="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-foreground hover:text-foreground/80 sm:hidden"
                    href={href}
                >
                    {hrefLabel || 'Open'} <ArrowRight className="h-4 w-4" />
                </a>
            )}
        </div>
    );
}

// ChecklistItem

export function ChecklistItem({
    done,
    onToggle,
    title,
    detail,
    href,
    ctaLabel,
    showAuthBadge,
}: {
    done: boolean;
    onToggle: () => void;
    title: string;
    detail?: string;
    href?: string;
    ctaLabel?: string;
    showAuthBadge?: boolean;
}): ReactElement {
    return (
        <div className="flex items-start gap-3 rounded-xl border border-border bg-card p-4">
            <button
                type="button"
                onClick={onToggle}
                className="mt-0.5 flex h-7 w-7 items-center justify-center rounded-lg border border-border bg-card hover:bg-muted"
                aria-label={done ? 'Mark as not done' : 'Mark as done'}
            >
                {done ? (
                    <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                ) : (
                    <Circle className="h-5 w-5 text-muted-foreground" />
                )}
            </button>
            <div className="min-w-0 flex-1">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="font-semibold text-foreground">{title}</p>
                            {showAuthBadge && <Badge tone="warning">Requires sign in</Badge>}
                        </div>
                        {detail && <p className="mt-1 text-sm text-muted-foreground">{detail}</p>}
                    </div>
                    {href && (
                        <a
                            className="flex items-center gap-1 text-sm font-semibold whitespace-nowrap text-foreground hover:text-foreground/80"
                            href={href}
                        >
                            {ctaLabel || 'Open'} <ArrowRight className="h-4 w-4" />
                        </a>
                    )}
                </div>
            </div>
        </div>
    );
}

// Section wrapper (expandable guide section)

export function GuideSection({
    id,
    title,
    icon,
    children,
    highlighted,
}: {
    id: string;
    title: string;
    icon: React.ReactNode;
    children: React.ReactNode;
    highlighted?: boolean | undefined;
}): ReactElement {
    return (
        <section id={id} className="scroll-mt-28">
            <div className="mb-4 flex items-center gap-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                    {icon}
                </div>
                <h2 className="text-2xl font-semibold text-foreground">{title}</h2>
            </div>
            <div className={highlighted ? 'rounded-xl p-1 ring-2 ring-ring/40' : ''}>
                <div className="space-y-3">{children}</div>
            </div>
        </section>
    );
}

// TourModal

export function InfoCard({
    icon,
    iconColor,
    title,
    description,
    linkLabel,
    linkHref,
    linkColor,
}: {
    icon: React.ReactNode;
    iconColor?: string;
    title: string;
    description: string;
    linkLabel?: string;
    linkHref?: string;
    linkColor?: string;
}): ReactElement {
    return (
        <div className="rounded-xl border border-border bg-card p-5">
            <div className="flex items-center gap-2">
                <span className={iconColor || 'text-foreground'}>{icon}</span>
                <p className="font-semibold text-foreground">{title}</p>
            </div>
            <p className="mt-2 text-sm text-muted-foreground">{description}</p>
            {linkLabel && linkHref && (
                <div className="mt-4">
                    <a
                        className={cn('text-sm font-semibold hover:opacity-80', linkColor || 'text-foreground')}
                        href={linkHref}
                    >
                        {linkLabel}
                    </a>
                </div>
            )}
        </div>
    );
}

// DetailPanel (a card with title + bullet list or text)

export function DetailPanel({
    title,
    items,
    text,
    linkLabel,
    linkHref,
}: {
    title: string;
    items?: string[];
    text?: string;
    linkLabel?: string;
    linkHref?: string;
}): ReactElement {
    return (
        <div className="rounded-lg border border-border bg-muted p-4">
            <p className="font-semibold text-foreground">{title}</p>
            {items && (
                <ul className="mt-2 space-y-1 text-sm text-muted-foreground">
                    {items.map((item) => (
                        <li key={item}>- {item}</li>
                    ))}
                </ul>
            )}
            {text && <p className="mt-2 text-sm text-muted-foreground">{text}</p>}
            {linkLabel && linkHref && (
                <div className="mt-3">
                    <a className="text-sm font-semibold text-foreground hover:text-foreground/80" href={linkHref}>
                        {linkLabel}
                    </a>
                </div>
            )}
        </div>
    );
}

// HighlightPanel (blue/emerald callout boxes)

export function HighlightPanel({
    bgClass,
    borderClass,
    titleClass,
    textClass,
    title,
    text,
    children,
}: {
    bgClass?: string;
    borderClass?: string;
    titleClass?: string;
    textClass?: string;
    title: string;
    text: string;
    children?: React.ReactNode;
}): ReactElement {
    return (
        <div className={cn('rounded-lg border p-4', bgClass || 'bg-muted', borderClass || 'border-foreground/25')}>
            <p className={cn('font-semibold', titleClass || 'text-foreground')}>{title}</p>
            <p className={cn('mt-1 text-sm', textClass || 'text-muted-foreground')}>{text}</p>
            {children}
        </div>
    );
}

// FAQ section (details/summary)

export function FaqItem({
    question,
    answer,
    links,
}: {
    question: string;
    answer: string;
    links?: { label: string; href: string }[] | undefined;
}): ReactElement {
    return (
        <details className="group rounded-lg border border-border bg-muted p-4">
            {/* The product's chevron, not the browser's triangle. */}
            <summary className="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold text-foreground [&::-webkit-details-marker]:hidden">
                {question}
                <ChevronDown
                    className="h-4 w-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180"
                    aria-hidden="true"
                />
            </summary>
            <p className="mt-2 text-sm text-muted-foreground">{answer}</p>
            {links && links.length > 0 && (
                <div className="mt-3 flex flex-wrap gap-2">
                    {links.map((l) => (
                        <a
                            key={l.href}
                            className="text-sm font-semibold text-foreground hover:text-foreground/80"
                            href={l.href}
                        >
                            {l.label}
                        </a>
                    ))}
                </div>
            )}
        </details>
    );
}
