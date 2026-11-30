import type { ReactElement } from 'react';
import { ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface Crumb {
    label: string;
    href?: string;
}

interface BreadcrumbsProps {
    items: Crumb[];
    className?: string;
}

export function Breadcrumbs({ items, className }: BreadcrumbsProps): ReactElement | null {
    if (items.length === 0) return null;

    return (
        <nav aria-label="Breadcrumb" className={cn('flex items-center text-sm', className)}>
            <ol className="flex items-center gap-1.5">
                {items.map((crumb, idx) => {
                    const isLast = idx === items.length - 1;
                    return (
                        <li key={`${crumb.label}-${String(idx)}`} className="flex items-center gap-1.5">
                            {crumb.href && !isLast ? (
                                <a
                                    href={crumb.href}
                                    className="text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    {crumb.label}
                                </a>
                            ) : (
                                <span
                                    aria-current={isLast ? 'page' : undefined}
                                    className={isLast ? 'font-medium text-foreground' : 'text-muted-foreground'}
                                >
                                    {crumb.label}
                                </span>
                            )}
                            {!isLast && <ChevronRight className="h-3.5 w-3.5 text-muted-foreground" />}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
