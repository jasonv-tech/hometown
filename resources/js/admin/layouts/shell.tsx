import type { ReactElement } from 'react';
import * as React from 'react';
import { usePage } from '@inertiajs/react';
import type { BreadcrumbItem } from './shell/Breadcrumbs';
import { sectionOf } from './shell/navState';
import { MobileSidebar, Sidebar } from './shell/Sidebar';
import { Topbar } from './shell/Topbar';

type ShellContain = 'fluid' | 'wide' | 'narrow';

export interface ShellProps {
    children: React.ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    title?: string;
    /** Tiny ALL-CAPS line above the title. Pages in the menu get their section's name; this is for the rest. */
    eyebrow?: string;
    /** Single-line description under the title. */
    subtitle?: React.ReactNode;
    actions?: React.ReactNode;
    /**
     * Content width behaviour, matches modern 2026 admin panels (Linear, Vercel, Stripe). Default `fluid` lets
     * data-heavy pages (tables, calendars) breathe across the viewport; `narrow` is the right call for settings /
     * profile forms; `wide` caps at 1536px for dashboards.
     */
    contain?: ShellContain;
    /** A bar that stays at the bottom of the page while it scrolls, such as a form's commit buttons. */
    footer?: React.ReactNode;
}

const CONTAIN_CLASS: Record<ShellContain, string> = {
    fluid: 'w-full px-6 py-6',
    wide: 'mx-auto w-full max-w-screen-2xl px-6 py-6',
    narrow: 'mx-auto w-full max-w-3xl px-6 py-6',
};

function PageHeading({
    overline,
    title,
    subtitle,
    actions,
}: {
    overline: string | undefined;
    title: string | undefined;
    subtitle: React.ReactNode;
    actions: React.ReactNode;
}): ReactElement {
    return (
        <div className="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0">
                {overline ? (
                    <p className="text-[13px] font-medium text-[hsl(var(--v2-fg-muted))]">
                        {overline}
                    </p>
                ) : null}
                {title ? (
                    <h1 className="text-2xl font-semibold tracking-[-0.02em] text-[hsl(var(--v2-fg))] sm:text-[28px] sm:leading-9">
                        {title}
                    </h1>
                ) : null}
                {subtitle ? <p className="mt-0.5 text-sm text-[hsl(var(--v2-fg-muted))]">{subtitle}</p> : null}
            </div>
            {/* A thumb's target on a phone: the page's buttons are 40px there, whatever size they ask for. */}
            {actions ? (
                <div className="flex flex-wrap items-center gap-2 max-sm:[&_a]:h-10 max-sm:[&_button]:h-10 max-sm:[&_select]:h-10">
                    {actions}
                </div>
            ) : null}
        </div>
    );
}

export function Shell({
    children,
    breadcrumbs,
    title,
    eyebrow,
    subtitle,
    actions,
    contain = 'fluid',
    footer,
}: ShellProps): ReactElement {
    const page = usePage();
    const currentPath = typeof window === 'undefined' ? page.url : window.location.pathname;
    // Every titled page carries its menu section above the title, so the title sits at the same height on all of them.
    const overline = sectionOf(currentPath) ?? eyebrow;
    const [mobileNavOpen, setMobileNavOpen] = React.useState(false);

    return (
        <div className="flex h-dvh bg-[hsl(var(--v2-surface-0))] font-[var(--v2-font-sans)] text-[hsl(var(--v2-fg))]">
            <Sidebar currentPath={currentPath} />
            <MobileSidebar
                open={mobileNavOpen}
                onClose={() => {
                    setMobileNavOpen(false);
                }}
                currentPath={currentPath}
            />
            <div className="flex min-w-0 flex-1 flex-col">
                <Topbar
                    breadcrumbs={breadcrumbs}
                    onOpenMobileNav={() => {
                        setMobileNavOpen(true);
                    }}
                />
                <main className="flex-1 overflow-auto">
                    <div className={CONTAIN_CLASS[contain]}>
                        {title || actions || overline ? (
                            <PageHeading overline={overline} title={title} subtitle={subtitle} actions={actions} />
                        ) : null}
                        {children}
                    </div>
                    {footer ? (
                        <div className="sticky bottom-0 z-10 border-t border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))]">
                            {footer}
                        </div>
                    ) : null}
                </main>
            </div>
        </div>
    );
}
