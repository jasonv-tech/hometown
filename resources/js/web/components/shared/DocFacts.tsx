import type { ComponentType, ReactElement } from 'react';

/** The figures a quote or an invoice shows: a labelled fact, and a line of the totals. */
export function Field({
    label,
    value,
    icon: Icon,
}: {
    label: string;
    value: string;
    icon?: ComponentType<{ className?: string | undefined }>;
}): ReactElement {
    return (
        <div className="rounded-lg border border-border bg-muted/30 p-3">
            <div className="flex items-center gap-1.5">
                {Icon ? <Icon className="h-3 w-3 text-muted-foreground" /> : null}
                <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">{label}</p>
            </div>
            <p className="mt-1 text-sm font-medium text-foreground">{value}</p>
        </div>
    );
}

export function Row({ label, value }: { label: string; value: string }): ReactElement {
    return (
        <div className="flex items-center justify-between">
            <span className="text-muted-foreground">{label}</span>
            <span className="font-medium text-foreground">{value}</span>
        </div>
    );
}
