import React from 'react';
import { cn } from '@/lib/utils';

/** One figure with its label and icon, in the portal's accent or a quiet gray. */
export function StatTile({
    label,
    value,
    icon: Icon,
    accent = false,
}: {
    label: string;
    value: string;
    icon: React.ComponentType<{ className?: string | undefined }>;
    accent?: boolean;
}): React.ReactElement {
    return (
        <div className="rounded-xl border border-border bg-card p-4 shadow-sm">
            <div className="flex items-start justify-between gap-2">
                <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">{label}</p>
                <span
                    className={cn(
                        'rounded-md p-1.5',
                        accent ? 'bg-muted text-foreground' : 'bg-muted text-muted-foreground',
                    )}
                >
                    <Icon className="h-4 w-4" />
                </span>
            </div>
            <p className="mt-2 text-2xl font-semibold text-foreground tabular-nums">{value}</p>
        </div>
    );
}
