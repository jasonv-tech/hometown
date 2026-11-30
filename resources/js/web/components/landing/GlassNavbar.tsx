import { useMemo, useState, type ReactElement } from 'react';
import { Menu, X } from 'lucide-react';
import { useScrolled } from '@/hooks/useScrolled';
import { publicNavItems } from '@/data/navigation';
import { cn } from '@/lib/utils';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { readSiteNav, visibleLinks } from '@/lib/siteNav';

interface GlassNavbarProps {
    currentPath?: string;
}

type SiteAuth = ReturnType<typeof readSiteNav>;
type NavLinks = typeof publicNavItems;

interface MenuProps {
    links: NavLinks;
    path: string;
    auth: SiteAuth;
}

const SECTIONS = [
    { label: 'Book a job', short: 'Book', href: '/' },
    { label: 'Store', short: 'Store', href: '/store' },
    { label: 'Developers', short: 'Developers', tiny: 'Devs', href: '/developers' },
] as const;

/** Which one is lit: Book a job on the home page and the booking pages, Developers on the requests too. */
function sectionOf(path: string): string | undefined {
    if (path === '/' || path.startsWith('/services') || path.startsWith('/book')) return '/';
    if (path.startsWith('/store')) return '/store';
    if (path.startsWith('/developers') || path.startsWith('/requests')) return '/developers';
    return undefined;
}

/**
 * Book a job, Store and Developers, beside the logo on every public page and every screen size, so the store is never
 * one menu away. One is lit only on its own pages: lit everywhere, Store read as the page the visitor was on (Jason,
 * 10-nov). He suggested the third one, lit when a new visitor lands on the home page.
 */
function SectionSwitch({ path }: { path: string }): ReactElement {
    const current = sectionOf(path);
    return (
        <div role="group" className="flex items-center rounded-full border border-border bg-muted/70 p-1" aria-label="Site sections">
            {SECTIONS.map((section) => (
                <a
                    key={section.href}
                    href={section.href}
                    aria-current={current === section.href ? 'page' : undefined}
                    className={cn(
                        'rounded-full px-2 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors duration-200 sm:px-4 sm:text-sm',
                        'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                        current === section.href
                            ? 'bg-primary text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)]'
                            : 'text-muted-foreground hover:text-foreground',
                    )}
                >
                    {'tiny' in section ? (
                        <>
                            <span className="min-[380px]:hidden">{section.tiny}</span>
                            <span className="hidden min-[380px]:inline sm:hidden">{section.short}</span>
                        </>
                    ) : (
                        <span className="sm:hidden">{section.short}</span>
                    )}
                    <span className="hidden sm:inline">{section.label}</span>
                </a>
            ))}
        </div>
    );
}

function DesktopLinks({ links, path, auth }: MenuProps): ReactElement {
    return (
        <div className="hidden items-center gap-1 lg:flex">
            {links.map((item) => (
                <a
                    key={item.href}
                    href={item.href}
                    className={cn(
                        'rounded-full px-4 py-2 text-sm font-medium transition-colors',
                        path === item.href ? 'text-foreground' : 'text-muted-foreground hover:text-foreground',
                    )}
                >
                    {item.label}
                </a>
            ))}
            {auth.authenticated ? (
                <a
                    href={auth.dashboard_url ?? '/portal/client'}
                    className="ml-2 rounded-full bg-foreground px-5 py-2 text-sm font-medium text-background transition-transform"
                >
                    Dashboard
                </a>
            ) : (
                <>
                    <a
                        href="/login"
                        className="ml-2 rounded-full px-4 py-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Sign in
                    </a>
                    <a
                        href="/register"
                        className="ml-1 rounded-full bg-primary px-5 py-2 text-sm font-semibold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)] transition-transform hover:-translate-y-px"
                    >
                        Start free
                    </a>
                </>
            )}
        </div>
    );
}

function MobileMenu({ links, path, auth }: MenuProps): ReactElement {
    return (
        <div className="animate-slideDown border-t border-border bg-background lg:hidden">
            <div className="space-y-1 px-4 py-4">
                {links.map((item) => (
                    <a
                        key={item.href}
                        href={item.href}
                        className={cn(
                            'block rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                            path === item.href
                                ? 'bg-accent text-accent-foreground'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                        )}
                    >
                        {item.label}
                    </a>
                ))}
                <div className="mt-3 border-t border-border pt-3">
                    {auth.authenticated ? (
                        <a
                            href={auth.dashboard_url ?? '/portal/client'}
                            className="block rounded-lg bg-foreground px-3 py-2.5 text-center text-sm font-medium text-background"
                        >
                            Dashboard
                        </a>
                    ) : (
                        <>
                            <a
                                href="/login"
                                className="block rounded-lg px-3 py-2.5 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                            >
                                Sign in
                            </a>
                            <a
                                href="/register"
                                className="mt-1 block rounded-lg bg-primary px-3 py-2.5 text-center text-sm font-semibold text-primary-foreground"
                            >
                                Start free
                            </a>
                        </>
                    )}
                </div>
            </div>
        </div>
    );
}

export function GlassNavbar({ currentPath }: GlassNavbarProps): ReactElement {
    const [mobileOpen, setMobileOpen] = useState(false);
    const scrolled = useScrolled(16);
    const path = currentPath ?? (typeof window !== 'undefined' ? window.location.pathname : '/');
    // A signed-in visitor gets a way back to their dashboard instead of "Sign in" and "Start free".
    const auth = useMemo(() => readSiteNav(), []);
    const links = useMemo(() => visibleLinks(publicNavItems, auth), [auth]);

    return (
        <nav
            className={cn(
                'fixed inset-x-0 top-0 z-50 transition-all duration-200',
                scrolled
                    ? 'glass-v2 border-b shadow-[0_1px_0_0_color-mix(in_oklch,var(--foreground)_6%,transparent)]'
                    : 'border-b border-transparent',
            )}
            aria-label="Primary"
        >
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <div className="flex min-w-0 items-center gap-2 sm:gap-5">
                    <a href="/" className="flex shrink-0 items-center" aria-label="Hometown Workforce home">
                        <BrandLogo className="h-7 w-auto sm:h-10 lg:h-11" />
                    </a>
                    <SectionSwitch path={path} />
                </div>

                <DesktopLinks links={links} path={path} auth={auth} />

                <div className="flex items-center gap-2 lg:hidden">
                    <button
                        type="button"
                        onClick={() => {
                            setMobileOpen((v) => !v);
                        }}
                        aria-label={mobileOpen ? 'Close menu' : 'Open menu'}
                        aria-expanded={mobileOpen}
                        className="inline-flex h-10 w-10 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                    >
                        {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                    </button>
                </div>
            </div>

            {mobileOpen ? <MobileMenu links={links} path={path} auth={auth} /> : null}
        </nav>
    );
}
