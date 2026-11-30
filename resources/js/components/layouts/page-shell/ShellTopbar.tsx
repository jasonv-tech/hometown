import React from 'react';
import { IconMenu2 as Menu, IconSearch as Search } from '@/components/icons';
import { Breadcrumbs, type Crumb } from '@/components/ui/Breadcrumbs';
import { NotificationsBell } from '@/components/ui/NotificationsBell';
import type { ProfileContext, User } from '@/types/user';
import { UserMenu } from './UserMenu';

/** The 56 px bar over every page: the menu button on a phone, where the page is, search, the bell and the avatar. */
export function ShellTopbar({
    crumbs,
    primaryAction,
    onOpenMenu,
    onSearch,
    user,
    context,
    profileLabel,
    accountHref,
}: {
    crumbs: Crumb[];
    primaryAction: React.ReactNode;
    onOpenMenu: () => void;
    onSearch: () => void;
    user: User | null;
    context: ProfileContext | null;
    profileLabel: string;
    accountHref: string;
}): React.ReactElement {
    return (
        <header className="sticky top-0 z-20">
            <div className="flex h-14 items-center gap-3 border-b border-border/60 bg-background px-4 sm:px-6 lg:px-8">
                <button
                    className="inline-flex h-10 w-10 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground lg:hidden"
                    onClick={onOpenMenu}
                    aria-label="Open menu"
                >
                    <Menu size={16} stroke={2} />
                </button>

                <div className="flex min-w-0 flex-1 items-center gap-3">
                    {crumbs.length > 0 ? <Breadcrumbs items={crumbs} className="hidden md:flex" /> : null}
                </div>

                <div className="flex items-center gap-1.5">
                    {primaryAction}
                    <button
                        type="button"
                        onClick={onSearch}
                        className="hidden h-9 w-56 items-center justify-between gap-2 rounded-md border border-border/70 bg-card/80 px-2.5 text-xs text-muted-foreground transition-colors hover:border-foreground/25 hover:text-foreground md:inline-flex"
                    >
                        <span className="flex items-center gap-1.5">
                            <Search size={12} stroke={2} />
                            Search anything…
                        </span>
                        <kbd className="rounded border border-border bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">
                            ⌘K
                        </kbd>
                    </button>
                    <button
                        type="button"
                        onClick={onSearch}
                        className="inline-flex h-10 w-10 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground md:hidden"
                        aria-label="Search"
                    >
                        <Search size={16} stroke={2} />
                    </button>
                    <NotificationsBell />
                    <UserMenu user={user} context={context} profileLabel={profileLabel} accountHref={accountHref} />
                </div>
            </div>
        </header>
    );
}
