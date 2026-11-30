import type { ReactElement } from 'react';
import React from 'react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { cn } from '@/lib/utils';

interface PublicLayoutProps {
    children: React.ReactNode;
    noFooter?: boolean;
}

/**
 * The public site's header and footer around a page: the same ones as the
 * home page, so moving to the guide never looks like changing sites.
 */
export default function PublicLayout({ children, noFooter = false }: PublicLayoutProps): ReactElement {
    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground focus:outline-none"
            >
                Skip to content
            </a>

            <GlassNavbar />

            <main id="main-content" className={cn('flex-1 pt-16', noFooter && 'flex flex-col')}>
                {children}
            </main>

            {!noFooter && <FooterExtended />}
        </div>
    );
}
