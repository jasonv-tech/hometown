import type { ReactElement } from 'react';
import * as React from 'react';
import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, X } from 'lucide-react';
import { cn } from '@/admin/lib/cn';
import { visibleNav, type NavItem, type navSections } from '@/admin/lib/nav';
import { Kbd } from '@/admin/ui/kbd';
import { ScrollArea } from '@/admin/ui/scroll-area';
import type { SharedProps } from '@/admin/types/shared';
import { isItemActive, readOpenSections, writeOpenSection } from './navState';

/** The sections the team works in every day start open; the rest stay tucked away until someone opens them. */
const DAY_TO_DAY = new Set(['Operations', 'Network']);

/**
 * Collapsible nav section. The section holding the current page is always open, and so is any the admin opened
 * before; the rest stay folded.
 */
function CollapsibleSection({
    section,
    currentPath,
    onNavigate,
}: {
    section: (typeof navSections)[number];
    currentPath: string;
    onNavigate?: (() => void) | undefined;
}): ReactElement {
    const hasActive = section.items.some((item) => isItemActive(item, currentPath));
    // A section someone opened stays open from page to page; the one with the current page always is.
    const [open, setOpen] = React.useState(
        () => hasActive || (readOpenSections()[section.label] ?? DAY_TO_DAY.has(section.label)),
    );
    const [wasActive, setWasActive] = React.useState(hasActive);
    if (hasActive !== wasActive) {
        setWasActive(hasActive);
        if (hasActive) setOpen(true);
    }

    const toggle = () => {
        writeOpenSection(section.label, !open);
        setOpen(!open);
    };

    return (
        <div className="mb-2">
            <button
                type="button"
                onClick={toggle}
                aria-expanded={open}
                className="group/label flex w-full items-center justify-between rounded-[var(--v2-radius-sm)] px-3 pt-2 pb-1 text-xs font-medium text-[hsl(var(--v2-sidebar-fg-muted))] transition-colors hover:text-white"
            >
                <span>{section.label}</span>
                <ChevronRight className={cn('size-3 shrink-0 opacity-0 transition group-hover/label:opacity-100', open && 'rotate-90')} />
            </button>
            {open ? (
                <div className="mt-0.5 flex flex-col gap-0.5">
                    {section.items.map((item) => (
                        <SidebarLink
                            key={item.href}
                            item={item}
                            active={isItemActive(item, currentPath)}
                            onNavigate={onNavigate}
                        />
                    ))}
                </div>
            ) : null}
        </div>
    );
}

function SidebarLink({
    item,
    active,
    onNavigate,
}: {
    item: NavItem;
    active: boolean;
    onNavigate: (() => void) | undefined;
}): ReactElement {
    const Icon = item.icon;
    return (
        <Link
            href={item.href}
            {...(onNavigate ? { onClick: onNavigate } : {})}
            className={cn(
                'group flex items-center gap-3 rounded-[var(--v2-radius-md)] px-3 py-2 text-sm transition-colors',
                active
                    ? 'bg-[hsl(var(--v2-sidebar-active-bg))] text-white'
                    : 'text-[hsl(var(--v2-sidebar-fg))] hover:bg-[hsl(var(--v2-sidebar-hover))] hover:text-white',
            )}
        >
            <Icon
                className={cn(
                    'size-4 shrink-0 transition-colors',
                    active ? 'text-[hsl(var(--v2-sidebar-active))]' : 'text-[hsl(var(--v2-sidebar-fg-muted))]',
                )}
            />
            <span className="flex-1 truncate">{item.label}</span>
            {item.badge ? (
                <span className="rounded-full bg-[hsl(var(--v2-sidebar-active))] px-1.5 text-[10px] font-semibold text-white">
                    {item.badge}
                </span>
            ) : null}
            {item.hotkey ? (
                <Kbd className="border-[hsl(var(--v2-sidebar-border))] bg-[hsl(var(--v2-sidebar-hover))] text-[hsl(var(--v2-sidebar-fg-muted))]">
                    {item.hotkey}
                </Kbd>
            ) : null}
        </Link>
    );
}

function SidebarContent({
    currentPath,
    onNavigate,
}: {
    currentPath: string;
    onNavigate?: (() => void) | undefined;
}): ReactElement {
    const page = usePage<
        SharedProps & { auth: { user: { permissions?: string[]; is_super_admin?: boolean } | null } }
    >();
    const perms = page.props.auth.user?.permissions ?? [];
    const isSuperAdmin = page.props.auth.user?.is_super_admin === true;
    const sections = visibleNav(perms, isSuperAdmin);

    return (
        <>
            <div className="flex h-14 items-center gap-2 border-b border-[hsl(var(--v2-sidebar-border))] px-4">
                {/* The real logo, the light-letter one: the sidebar is dark. */}
                <img src="/images/title-card-dark.png" alt="Hometown Workforce" width={480} height={118} className="h-8 w-auto" />
                <span className="ml-auto rounded-full border border-[hsl(var(--v2-sidebar-border))] px-2 py-0.5 text-[11px] font-medium text-[hsl(var(--v2-sidebar-fg-muted))]">
                    Admin
                </span>
            </div>

            <ScrollArea className="flex-1" viewportClassName="px-3 py-4">
                {sections.map((section) => (
                    <CollapsibleSection
                        key={section.label}
                        section={section}
                        currentPath={currentPath}
                        onNavigate={onNavigate}
                    />
                ))}
            </ScrollArea>
        </>
    );
}

export function Sidebar({ currentPath }: { currentPath: string }): ReactElement {
    return (
        <aside
            className="hidden w-64 shrink-0 border-r border-[hsl(var(--v2-sidebar-border))] bg-[hsl(var(--v2-sidebar-bg))] lg:flex lg:flex-col"
            style={{ zIndex: 'var(--v2-z-sidebar)' }}
        >
            <SidebarContent currentPath={currentPath} />
        </aside>
    );
}

export function MobileSidebar({
    open,
    onClose,
    currentPath,
}: {
    open: boolean;
    onClose: () => void;
    currentPath: string;
}): ReactElement | null {
    React.useEffect(() => {
        if (!open) return;
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('keydown', onKey);
        // Lock body scroll while drawer is open
        const prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => {
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = prevOverflow;
        };
    }, [open, onClose]);

    if (!open) return null;

    return (
        <div className="fixed inset-0 z-[var(--v2-z-drawer)] lg:hidden">
            <div className="absolute inset-0 bg-black/50" onClick={onClose} aria-hidden />
            <aside
                className="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col border-r border-[hsl(var(--v2-sidebar-border))] bg-[hsl(var(--v2-sidebar-bg))] shadow-2xl"
                role="dialog"
                aria-modal="true"
                aria-label="Admin navigation"
            >
                <button
                    type="button"
                    onClick={onClose}
                    className="absolute top-2 right-2 z-10 flex size-8 items-center justify-center rounded-[var(--v2-radius-md)] text-[hsl(var(--v2-sidebar-fg-muted))] hover:bg-[hsl(var(--v2-sidebar-hover))] hover:text-white"
                    aria-label="Close navigation"
                >
                    <X className="size-4" />
                </button>
                <SidebarContent currentPath={currentPath} onNavigate={onClose} />
            </aside>
        </div>
    );
}
