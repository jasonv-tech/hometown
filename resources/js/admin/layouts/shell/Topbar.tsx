import type { ReactElement } from 'react';
import * as React from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { LifeBuoy, LogOut, Menu, Search } from 'lucide-react';
import { Kbd } from '@/admin/ui/kbd';
import { usePalette } from '@/admin/ui/command-palette';
import { Button } from '@/admin/ui/button';
import type { SharedProps } from '@/admin/types/shared';
import { Breadcrumbs, type BreadcrumbItem } from './Breadcrumbs';

type AuthUser = NonNullable<SharedProps['auth']['user']>;

/** A click outside the menu or Escape closes it. */
function useDismiss(open: boolean, close: () => void, menuRef: React.RefObject<HTMLDivElement>): void {
    React.useEffect(() => {
        if (!open) return undefined;
        const onDocClick = (e: MouseEvent) => {
            if (menuRef.current && e.target instanceof Node && !menuRef.current.contains(e.target)) close();
        };
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') close();
        };
        document.addEventListener('mousedown', onDocClick);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onDocClick);
            document.removeEventListener('keydown', onKey);
        };
    }, [open, close, menuRef]);
}

function logout(): void {
    // Use Inertia's router so the XSRF-TOKEN cookie is honored properly (manual <form> POSTs were tripping the 419
    // page after deploys when the meta tag fell out of sync with the cookie).
    router.post(
        '/logout',
        {},
        {
            onError: () => {
                window.location.href = '/';
            },
            onFinish: () => {
                window.location.href = '/';
            },
        },
    );
}

function UserMenu({ user }: { user: AuthUser }): ReactElement {
    const [menuOpen, setMenuOpen] = React.useState(false);
    const menuRef = React.useRef<HTMLDivElement>(null);
    const close = React.useCallback(() => {
        setMenuOpen(false);
    }, []);
    useDismiss(menuOpen, close, menuRef);
    return (
        <div className="relative" ref={menuRef}>
            <button
                type="button"
                onClick={() => {
                    setMenuOpen((o) => !o);
                }}
                className="flex items-center gap-2 rounded-[var(--v2-radius-md)] py-1 pr-1 pl-2 transition-colors hover:bg-[hsl(var(--v2-surface-1))]"
                aria-haspopup="menu"
                aria-expanded={menuOpen}
            >
                <div className="hidden text-right md:block">
                    <p className="text-xs leading-none font-medium text-[hsl(var(--v2-fg))]">
                        {user.first_name} {user.last_name}
                    </p>
                    <p className="mt-0.5 text-[10px] text-[hsl(var(--v2-fg-muted))]">{user.email}</p>
                </div>
                <div className="flex size-8 items-center justify-center rounded-full bg-[hsl(var(--v2-primary-soft))] text-xs font-semibold text-[hsl(var(--v2-fg))]">
                    {user.first_name.charAt(0)}
                    {user.last_name.charAt(0)}
                </div>
            </button>
            {menuOpen ? (
                <div
                    role="menu"
                    className="absolute top-full right-0 z-50 mt-2 w-56 overflow-hidden rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] shadow-lg"
                >
                    <div className="border-b border-[hsl(var(--v2-border))] px-3 py-2 md:hidden">
                        <p className="text-xs font-medium text-[hsl(var(--v2-fg))]">
                            {user.first_name} {user.last_name}
                        </p>
                        <p className="mt-0.5 truncate text-xs text-[hsl(var(--v2-fg-muted))]">{user.email}</p>
                    </div>
                    <Link
                        href="/dashboard/v2/profile"
                        className="flex items-center gap-2 px-3 py-2 text-sm text-[hsl(var(--v2-fg))] transition-colors hover:bg-[hsl(var(--v2-surface-1))]"
                        onClick={() => {
                            setMenuOpen(false);
                        }}
                    >
                        Your profile
                    </Link>
                    <button
                        type="button"
                        onClick={logout}
                        className="flex w-full items-center gap-2 border-t border-[hsl(var(--v2-border))] px-3 py-2 text-left text-sm text-[hsl(var(--v2-destructive-fg))] transition-colors hover:bg-[hsl(var(--v2-destructive-soft))]"
                    >
                        <LogOut className="size-4" />
                        Log out
                    </button>
                </div>
            ) : null}
        </div>
    );
}

function CommandSearch(): ReactElement {
    const palette = usePalette();
    return (
        <button
            type="button"
            onClick={() => {
                palette.setOpen(true);
            }}
            className="ml-auto flex h-8 items-center gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] px-3 text-xs text-[hsl(var(--v2-fg-subtle))] transition-colors hover:border-[hsl(var(--v2-border-strong))] sm:w-[260px]"
            aria-label="Open command palette"
        >
            <Search className="size-3.5" />
            <span className="hidden sm:inline">Search or run a command</span>
            <div className="ml-auto hidden items-center gap-0.5 sm:flex">
                <Kbd>⌘</Kbd>
                <Kbd>K</Kbd>
            </div>
        </button>
    );
}

function SupportLink({ openTickets }: { openTickets: number }): ReactElement {
    return (
        <Button
            variant="ghost"
            size="icon-sm"
            aria-label={
                openTickets > 0
                    ? `Support, ${String(openTickets)} unresolved ${openTickets === 1 ? 'ticket' : 'tickets'}`
                    : 'Support'
            }
            className="relative"
            asChild
        >
            <Link href="/dashboard/v2/support" title="Support tickets">
                <LifeBuoy className="size-4" />
                {openTickets > 0 ? (
                    <span
                        aria-hidden
                        className="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[hsl(var(--v2-destructive))] px-1 text-[10px] font-semibold text-[hsl(var(--v2-fg-on-primary))] tabular-nums"
                    >
                        {openTickets > 99 ? '99+' : openTickets}
                    </span>
                ) : null}
            </Link>
        </Button>
    );
}

export function Topbar({
    breadcrumbs = [],
    onOpenMobileNav,
}: {
    breadcrumbs?: BreadcrumbItem[] | undefined;
    onOpenMobileNav?: (() => void) | undefined;
}): ReactElement {
    const page = usePage<SharedProps>();
    const user = page.props.auth.user;
    return (
        <header className="flex h-14 items-center gap-2 border-b border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] px-4 sm:gap-4 sm:px-6">
            {onOpenMobileNav ? (
                <Button
                    variant="ghost"
                    size="icon-sm"
                    onClick={onOpenMobileNav}
                    aria-label="Open navigation"
                    className="lg:hidden"
                >
                    <Menu className="size-4" />
                </Button>
            ) : null}
            <Breadcrumbs items={breadcrumbs} />
            <CommandSearch />
            <SupportLink openTickets={page.props.open_tickets ?? 0} />
            {user ? <UserMenu user={user} /> : null}
        </header>
    );
}
