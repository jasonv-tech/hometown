import React, { useState } from 'react';
import { IconChevronRight, IconLogout as LogOut, IconX as X } from '@/components/icons';
import { Picture } from '@/components/shared/Picture';
import { csrfToken } from '@/lib/csrf';
import { cn } from '@/lib/utils';
import type { NavGroup, NavItem } from '../PageShell.types';

/**
 * The pages a pro opens every day: always in sight at the top of a long menu, with no heading. The rest of the menu
 * folds into its groups below them.
 */
const EVERY_DAY = [
    'contractor-dashboard',
    'contractor-projects',
    'contractor-calendar',
    'contractor-messages',
    'contractor-customers',
    'contractor-quotes',
    'contractor-invoices',
];

function NavLink({ item, active, hidden = false }: { item: NavItem; active: boolean; hidden?: boolean }): React.ReactElement {
    const Icon = item.icon;
    return (
        <a
            href={item.href}
            aria-current={active ? 'page' : undefined}
            tabIndex={hidden ? -1 : undefined}
            className={cn(
                'group relative flex min-h-10 items-center gap-2.5 rounded-md px-2.5 py-1.5 text-[13px] font-medium transition-colors duration-100 lg:min-h-0',
                active
                    ? 'bg-sidebar-accent text-white before:absolute before:inset-y-1.5 before:-left-3 before:w-[3px] before:rounded-r-full before:bg-sidebar-primary before:content-[""]'
                    : 'text-sidebar-foreground/65 hover:bg-sidebar-accent/70 hover:text-sidebar-foreground',
            )}
        >
            <Icon
                className={cn('h-4 w-4 shrink-0 transition-colors', active ? 'text-sidebar-primary' : 'group-hover:text-sidebar-foreground')}
                stroke={1.75}
            />
            <span className="truncate">{item.label}</span>
        </a>
    );
}

/**
 * One collapsible sidebar group. In a long menu it starts open only when it holds the current page, so the rest
 * stay tucked away. Clicking the label toggles it.
 */
function CollapsibleNavGroup({
    group,
    activePage,
    defaultOpen,
}: {
    group: NavGroup;
    activePage: string;
    defaultOpen: boolean;
}): React.ReactElement {
    const hasActive = group.items.some((item) => item.page === activePage);
    const [toggled, setToggled] = useState<boolean | null>(null);
    const open = toggled ?? (hasActive || defaultOpen);

    return (
        <div className="mb-1.5">
            <button
                type="button"
                onClick={() => {
                    setToggled(!open);
                }}
                aria-expanded={open}
                className="group/label flex min-h-9 w-full items-center justify-between rounded-md px-2.5 pt-2 pb-1 text-xs font-medium text-sidebar-foreground/45 transition-colors hover:text-sidebar-foreground/80 lg:min-h-0"
            >
                <span>{group.label}</span>
                <IconChevronRight
                    className={cn('h-3 w-3 shrink-0 opacity-60 transition group-hover/label:opacity-100', open && 'rotate-90')}
                    stroke={2}
                />
            </button>
            <div className="nav-collapse" data-open={open} aria-hidden={!open}>
                <div className="mt-0.5 space-y-0.5">
                    {group.items.map((item) => (
                        <NavLink key={item.page} item={item} active={activePage === item.page} hidden={!open} />
                    ))}
                </div>
            </div>
        </div>
    );
}

/** The ink rail: the logo home, the portal's menu, an optional footer (setup steps) and signing out. */
export function ShellSidebar({
    navGroups,
    activePage,
    homeHref,
    label,
    footer,
    mobileOpen,
    onClose,
}: {
    navGroups: NavGroup[];
    activePage: string;
    homeHref: string;
    label: string;
    footer: React.ReactNode;
    mobileOpen: boolean;
    onClose: () => void;
}): React.ReactElement {
    // A short menu (the client's eleven links) shows every group open, so no link is hidden. A long one (the pro's)
    // pins the pages of every day on top and folds the rest into closed groups, so it fits a laptop's height.
    const shortMenu = navGroups.reduce((count, group) => count + group.items.length, 0) <= 12;
    const items = navGroups.flatMap((group) => group.items);
    const pinned = shortMenu ? [] : EVERY_DAY.flatMap((page) => items.filter((item) => item.page === page));
    const folded = navGroups
        .map((group) => ({ ...group, items: group.items.filter((item) => !pinned.includes(item)) }))
        .filter((group) => group.items.length > 0);

    return (
        <aside
            className={cn(
                'sidebar-surface fixed inset-y-0 left-0 z-40 w-60 shrink-0 border-r border-sidebar-border bg-sidebar text-sidebar-foreground lg:sticky lg:top-0 lg:h-screen',
                mobileOpen ? 'flex' : 'hidden lg:flex',
                'flex-col',
            )}
            aria-label={label}
        >
            <div className="flex h-14 items-center justify-between border-b border-sidebar-border/50 px-4">
                {/* The real logo, the light-letter one: the sidebar is dark in both themes. */}
                <a href={homeHref} className="flex min-w-0 items-center gap-2 transition-opacity hover:opacity-80">
                    <Picture
                        src="/images/title-card-dark.png"
                        srcSet="/images/title-card-dark.png 480w, /images/title-card-dark-3x.png 720w"
                        sizes="150px"
                        width={480}
                        height={118}
                        alt="Hometown Workforce"
                        className="h-9 w-auto"
                    />
                </a>
                <button
                    className="flex size-9 items-center justify-center rounded-md text-sidebar-foreground/60 transition-colors hover:bg-sidebar-accent hover:text-sidebar-foreground lg:hidden"
                    onClick={onClose}
                    aria-label="Close menu"
                >
                    <X size={14} stroke={2} />
                </button>
            </div>

            <nav className="flex-1 overflow-y-auto px-3 py-3">
                {pinned.length > 0 ? (
                    <div className="mb-3 space-y-0.5 border-b border-sidebar-border/60 pb-3">
                        {pinned.map((item) => (
                            <NavLink key={item.page} item={item} active={activePage === item.page} />
                        ))}
                    </div>
                ) : null}
                {folded.map((group) => (
                    <CollapsibleNavGroup key={group.label} group={group} activePage={activePage} defaultOpen={shortMenu} />
                ))}
            </nav>

            {footer === null || footer === false ? null : (
                // empty:hidden: once setup is done the card renders nothing, and its strip goes with it.
                <div className="border-t border-sidebar-border/50 px-3 py-2.5 empty:hidden">{footer}</div>
            )}

            <form action="/logout" method="POST" className="border-t border-sidebar-border/50 p-2">
                <input type="hidden" name="_token" value={csrfToken()} />
                <button
                    type="submit"
                    className="flex w-full items-center gap-2.5 rounded-md px-2.5 py-1.5 text-[13px] font-medium text-sidebar-foreground/55 transition-colors hover:bg-sidebar-accent/60 hover:text-sidebar-foreground"
                >
                    <LogOut className="h-4 w-4 shrink-0" stroke={1.75} />
                    Sign out
                </button>
            </form>
        </aside>
    );
}
