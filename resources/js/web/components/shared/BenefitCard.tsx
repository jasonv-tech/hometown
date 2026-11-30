import type React from 'react';

/** One thing an account gives, as the pages that offer a new profile list them. */
export function BenefitCard({
    icon: Icon,
    title,
    description,
}: {
    icon: React.ElementType;
    title: string;
    description: string;
}): React.ReactElement {
    return (
        <article className="flex gap-4 rounded-[var(--radius-card)] border border-border/80 bg-card p-5 shadow-[var(--surface-highlight),var(--shadow-tile)]">
            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-portal-accent-soft text-foreground">
                <Icon size={20} stroke={1.75} />
            </span>
            <div className="min-w-0">
                <h3 className="text-sm font-semibold text-foreground">{title}</h3>
                <p className="mt-1 text-sm text-muted-foreground">{description}</p>
            </div>
        </article>
    );
}
