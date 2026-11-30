import type { ReactElement } from 'react';
import { Fragment } from 'react';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

export interface BreadcrumbItem {
    label: string;
    href?: string;
}

export function Breadcrumbs({ items }: { items: BreadcrumbItem[] }): ReactElement | null {
    if (!items.length) return null;
    // On a phone the page's title sits right under the bar, so the bar offers
    // the way back instead of repeating it; the full trail would not fit anyway.
    const parent = items
        .slice(0, -1)
        .reverse()
        .find((crumb) => crumb.href);
    return (
        <nav
            aria-label="Breadcrumb"
            className="flex min-w-0 items-center gap-1.5 text-xs text-[hsl(var(--v2-fg-muted))]"
        >
            {parent?.href ? (
                <Link
                    href={parent.href}
                    className="-ml-1 flex h-9 min-w-0 items-center gap-1 rounded-[var(--v2-radius-sm)] px-1 font-medium text-[hsl(var(--v2-fg))] outline-none focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)] sm:hidden"
                >
                    <ChevronLeft className="size-4 shrink-0" aria-hidden />
                    <span className="truncate">{parent.label}</span>
                </Link>
            ) : null}
            {items.map((crumb, i) => {
                const last = i === items.length - 1;
                return (
                    <Fragment key={crumb.href ?? `${crumb.label}-${String(i)}`}>
                        {crumb.href && !last ? (
                            <Link
                                href={crumb.href}
                                className="hidden shrink-0 hover:text-[hsl(var(--v2-fg))] sm:inline"
                            >
                                {crumb.label}
                            </Link>
                        ) : (
                            <span
                                className={
                                    last
                                        ? 'hidden truncate font-medium text-[hsl(var(--v2-fg))] sm:inline'
                                        : 'hidden shrink-0 sm:inline'
                                }
                                aria-current={last ? 'page' : undefined}
                            >
                                {crumb.label}
                            </span>
                        )}
                        {!last ? <ChevronRight className="hidden size-3 shrink-0 sm:block" aria-hidden /> : null}
                    </Fragment>
                );
            })}
        </nav>
    );
}
