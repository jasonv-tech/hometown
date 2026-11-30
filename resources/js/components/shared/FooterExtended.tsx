import type { ReactElement } from 'react';
import React from 'react';
import { Instagram, Facebook, Linkedin } from 'lucide-react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { readSiteNav, visibleLinks } from '@/lib/siteNav';

const productLinks = [
    { label: 'How it works', href: '/how-it-works' },
    { label: 'Finished jobs', href: '/work' },
    { label: 'Pricing', href: '/pricing' },
    { label: 'Store', href: '/store' },
    { label: 'Platform guide', href: '/guide' },
    { label: 'Services', href: '/services' },
];

const companyLinks = [
    { label: 'About', href: '/about' },
    { label: 'Contact', href: '/contact' },
    { label: 'Help center', href: '/help' },
    { label: 'Support', href: '/support' },
];

const legalLinks = [
    { label: 'Terms of service', href: '/terms-of-service' },
    { label: 'Privacy policy', href: '/privacy-policy' },
    { label: 'Community guidelines', href: '/community-guidelines' },
    { label: 'Copyright', href: '/legal/copyright' },
    { label: 'Delete your account', href: '/account-deletion' },
];

/** The X mark; lucide only draws the retired bird. */
function XLogo({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 24 24" fill="currentColor" className={className} aria-hidden="true">
            <path d="M17.75 3h3.07l-6.71 7.67L22 21h-6.18l-4.84-6.33L5.44 21H2.37l7.18-8.2L2 3h6.34l4.37 5.78L17.75 3Zm-1.08 16.2h1.7L7.4 4.72H5.58l11.09 14.48Z" />
        </svg>
    );
}

const socials = [
    { label: 'X', href: 'https://x.com/hometownworkforce', Icon: XLogo },
    { label: 'Instagram', href: 'https://instagram.com/hometownworkforce', Icon: Instagram },
    { label: 'Facebook', href: 'https://facebook.com/hometownworkforce', Icon: Facebook },
    { label: 'LinkedIn', href: 'https://linkedin.com/company/hometownworkforce', Icon: Linkedin },
];

export function FooterExtended(): ReactElement {
    const nav = React.useMemo(() => readSiteNav(), []);
    const [year] = React.useState(() => new Date().getFullYear());
    return (
        <footer className="border-t border-border bg-background text-foreground">
            <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <div className="grid gap-10 lg:grid-cols-12">
                    <div className="lg:col-span-4">
                        <a href="/" className="inline-flex items-center" aria-label="Hometown Workforce home">
                            <BrandLogo className="h-12 w-auto" />
                        </a>
                        <p className="mt-4 max-w-sm text-sm leading-6 text-muted-foreground">
                            Hometown Workforce connects homeowners with local pros our team has verified, and gives pros
                            the tools to run their business.
                        </p>
                    </div>

                    <div className="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-8">
                        <FooterColumn title="Product" links={visibleLinks(productLinks, nav)} />
                        <FooterColumn title="Company" links={companyLinks} />
                        <FooterColumn title="Legal" links={legalLinks} />
                    </div>
                </div>

                <div className="mt-12 flex flex-col items-start justify-between gap-6 border-t border-border pt-8 sm:flex-row sm:items-center">
                    <p className="text-sm text-muted-foreground">
                        &copy; {year} Hometown Workforce LLC. All rights reserved.
                    </p>
                    <ul className="flex gap-3" aria-label="Social media">
                        {socials.map(({ label, href, Icon }) => (
                            <li key={label}>
                                <a
                                    href={href}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label={label}
                                    className="inline-flex h-9 w-9 items-center justify-center rounded-full border border-border text-muted-foreground transition-colors hover:border-primary hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                                >
                                    <Icon className="h-4 w-4" aria-hidden="true" />
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </footer>
    );
}

function FooterColumn({ title, links }: { title: string; links: { label: string; href: string }[] }) {
    return (
        <div>
            <h2 className="text-sm font-semibold text-foreground">{title}</h2>
            <ul className="mt-4 space-y-3">
                {links.map((link) => (
                    <li key={link.href}>
                        <a
                            href={link.href}
                            className="text-sm text-muted-foreground transition-colors hover:text-foreground focus-visible:underline focus-visible:outline-none"
                        >
                            {link.label}
                        </a>
                    </li>
                ))}
            </ul>
        </div>
    );
}
