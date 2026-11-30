import React, { useEffect, useState } from 'react';
import { ChatNotificationsPoller } from '@/components/shared/ChatNotificationsPoller';
import { SidebarSetupProgress } from '@/components/shared/SidebarSetupProgress';
import type { Crumb } from '@/components/ui/Breadcrumbs';
import { CommandPalette, useCommandPaletteHotkey, type CommandItem } from '@/components/ui/CommandPalette';
import { cn } from '@/lib/utils';
import type { ProfileContext, User } from '@/types/user';
import { contractorNavGroups } from './contractorNav';
import { ShellSidebar } from './page-shell/ShellSidebar';
import { ShellTopbar } from './page-shell/ShellTopbar';
import { useClosedPanelNotice } from './page-shell/useClosedPanelNotice';
import {
    commandsOf,
    crumbsOf,
    navPlaceOf,
    portalOf,
    renderedProfileContext,
    setupItemsOf,
} from './page-shell/shell-nav';
import type { NavGroup } from './PageShell.types';
import { PrivacyUpdateNotice } from './PrivacyUpdateNotice';

// Re-export for backwards compat with consumers that imported NavGroup/NavItem from here
interface PageShellProps {
    user: User | null;
    profileContext: ProfileContext | null;
    currentPage: string;
    title?: React.ReactNode;
    subtitle?: React.ReactNode;
    /** Not shown: where a page lives is in its breadcrumbs. Accepted so the pages that pass it compile. */
    eyebrow?: string;
    breadcrumbs?: Crumb[];
    actions?: React.ReactNode;
    commandItems?: CommandItem[];
    children: React.ReactNode;
    containerClassName?: string;
    /** The left rail's menu; the contractor portal's when none is given. */
    navigation?: NavGroup[];
    /** Home link (logo anchor). Defaults to /portal/contractor. */
    homeHref?: string;
    /** Label under the user's name in the avatar dropdown. */
    profileLabel?: string;
    /** aria-label for the sidebar nav. */
    navAriaLabel?: string;
    /** No padding and no title block, so a full-bleed layout (a chat column) can fill the viewport. */
    fullBleed?: boolean;
    primaryAction?: React.ReactNode;
    /** Pinned above "Sign out", the setup steps by default. False leaves it empty: the pro's home lists them in Setup. */
    sidebarFooter?: React.ReactNode;
}

const filled = (node: React.ReactNode): boolean => node !== undefined && node !== null && node !== false && node !== '';

/** The page's title, subtitle and own buttons; nothing when it has neither a title nor buttons. */
function PageHeader({
    title,
    subtitle,
    actions,
}: Pick<PageShellProps, 'title' | 'subtitle' | 'actions'>): React.ReactElement | null {
    if (!filled(title) && !filled(actions)) return null;
    return (
        <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0">
                {filled(title) ? (
                    <h1 className="font-display text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-[28px] sm:leading-9">{title}</h1>
                ) : null}
                {filled(subtitle) ? (
                    <p className="mt-1 max-w-2xl text-sm text-muted-foreground">{subtitle}</p>
                ) : null}
            </div>
            {/* A thumb's target on a phone: the page's own buttons are 40px there, whatever size they ask for. */}
            {filled(actions) ? (
                <div className="flex flex-wrap items-center gap-2 max-sm:[&_[data-slot=select-trigger]]:h-10 max-sm:[&_a]:h-10 max-sm:[&_button]:h-10">
                    {actions}
                </div>
            ) : null}
        </div>
    );
}

/** The page itself: in a full-bleed layout the content fills the column, otherwise it sits under the header. */
function ShellMain({ props, header }: { props: PageShellProps; header: React.ReactElement }): React.ReactElement {
    if (props.fullBleed === true) {
        // A full-width page with a title (a conversation list) keeps the same header; one without (the chat) is all conversation.
        return (
            <main className={cn('flex min-h-0 flex-1 flex-col overflow-hidden', props.containerClassName)}>
                {filled(props.title) ? <div className="px-4 pt-4 sm:px-6 sm:pt-5 lg:px-8 lg:pt-6">{header}</div> : null}
                {props.children}
            </main>
        );
    }
    return (
        <main className={cn('flex-1 px-4 py-4 sm:px-6 sm:py-5 lg:px-8 lg:py-6', props.containerClassName)}>
            <PrivacyUpdateNotice user={props.user} />
            {header}
            <div>{props.children}</div>
        </main>
    );
}

/** The menu without the panels the team switched off for this account: an item whose page sits under a closed path. */
function withoutClosed(groups: NavGroup[], closedPaths: string[] | undefined): NavGroup[] {
    if (!closedPaths?.length) return groups;
    const closed = (href: string) => closedPaths.some((path) => href === path || href.startsWith(`${path}/`));
    return groups
        .map((group) => ({ ...group, items: group.items.filter((item) => !closed(item.href)) }))
        .filter((group) => group.items.length > 0);
}

/** The shell's settings with their defaults: the contractor portal's menu and home unless the page names its own. */
function settingsOf(
    props: PageShellProps,
    context: ProfileContext | null,
): {
    homeHref: string;
    navGroups: NavGroup[];
    navLabel: string;
    profileLabel: string;
    commands: CommandItem[];
} {
    return {
        homeHref: props.homeHref ?? '/portal/contractor',
        navGroups: withoutClosed(props.navigation ?? contractorNavGroups, context?.closedPaths),
        navLabel: props.navAriaLabel ?? 'Primary navigation',
        profileLabel: props.profileLabel ?? 'Pro',
        commands: props.commandItems ?? [],
    };
}

/** Every portal page's frame: the menu rail, the top bar, the page's header and its content, and the search palette. */
export function PageShell(props: PageShellProps): React.ReactElement {
    const { user, currentPage } = props;
    // A page that passes no context gets the one the server rendered with it.
    const profileContext = props.profileContext ?? renderedProfileContext();
    const { homeHref, navGroups, navLabel, profileLabel, commands } = settingsOf(props, profileContext);
    const nav = navPlaceOf(navGroups, currentPage);
    const portal = portalOf(currentPage, homeHref);
    const fullBleed = props.fullBleed === true;
    const [mobileOpen, setMobileOpen] = useState(false);
    const [paletteOpen, setPaletteOpen] = useState(false);
    useCommandPaletteHotkey(setPaletteOpen);
    useClosedPanelNotice();

    // The portal's accent on <body>, so modals and other portals inherit it; it stays on unmount to avoid a flicker.
    useEffect(() => {
        if (portal !== null) document.body.dataset['portal'] = portal;
    }, [portal]);

    return (
        <div
            className={cn(
                'portal-canvas flex bg-background text-foreground',
                fullBleed ? 'h-[100dvh] overflow-hidden' : 'min-h-screen',
            )}
        >
            <ChatNotificationsPoller {...(user === null ? {} : { userId: user.id })} />
            <ShellSidebar
                navGroups={navGroups}
                activePage={nav.page}
                homeHref={homeHref}
                label={navLabel}
                footer={props.sidebarFooter ?? <SidebarSetupProgress items={setupItemsOf(homeHref)} />}
                mobileOpen={mobileOpen}
                onClose={() => {
                    setMobileOpen(false);
                }}
            />
            {mobileOpen ? (
                <button
                    aria-label="Close navigation"
                    className="fixed inset-0 z-30 bg-black/50 lg:hidden"
                    onClick={() => {
                        setMobileOpen(false);
                    }}
                />
            ) : null}
            <div className={cn('relative isolate flex min-w-0 flex-1 flex-col', fullBleed && 'min-h-0')}>
                <ShellTopbar
                    crumbs={crumbsOf({ breadcrumbs: props.breadcrumbs, homeHref, currentPage, nav })}
                    primaryAction={props.primaryAction}
                    onOpenMenu={() => {
                        setMobileOpen(true);
                    }}
                    onSearch={() => {
                        setPaletteOpen(true);
                    }}
                    user={user}
                    context={profileContext}
                    profileLabel={profileLabel}
                    accountHref={portal === 'client' ? '/portal/client/account' : '/portal/account'}
                />
                <ShellMain
                    props={props}
                    header={<PageHeader title={props.title} subtitle={props.subtitle} actions={props.actions} />}
                />
            </div>
            <CommandPalette
                open={paletteOpen}
                onOpenChange={setPaletteOpen}
                items={commandsOf(navGroups, portal, commands)}
            />
        </div>
    );
}
