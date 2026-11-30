import type { ReactElement } from 'react';
import { ArrowRight, Star } from 'lucide-react';
import { ROLE_CONTRACTOR, type GuideRole } from '@/data/guide-sections';

const OUTLINE_LINK =
    'inline-flex items-center gap-2 rounded-xl border border-border bg-card px-4 py-2 text-sm font-medium text-foreground transition-all hover:bg-muted';
const SOLID_LINK =
    'inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C]';

export function GuideHero({ role }: { role: GuideRole }): ReactElement {
    const pro = role === ROLE_CONTRACTOR;
    return (
        <div className="rounded-xl border border-border bg-card p-6 md:p-8">
            <div className="flex flex-wrap items-start justify-between gap-6">
                <div className="min-w-0">
                    <div className="inline-flex items-center gap-2 rounded-full border border-foreground/25 bg-muted px-4 py-2 text-foreground">
                        <Star className="h-4 w-4" />
                        <span className="text-sm font-semibold">{pro ? 'Pro' : 'Customer'} guide</span>
                    </div>
                    <h1 className="mt-4 text-3xl font-semibold text-foreground md:text-4xl">
                        How Hometown Workforce works, step by step
                    </h1>
                    <p className="mt-2 font-medium text-muted-foreground">
                        {pro
                            ? 'Setting up your business, getting booked through Homie, running your jobs and earning points.'
                            : 'Signing up, booking a pro through Homie, following your appointment and messaging your pro.'}
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <a className={OUTLINE_LINK} href="/how-it-works">
                        How it works <ArrowRight className="h-4 w-4" />
                    </a>
                    <a className={OUTLINE_LINK} href="/">
                        Home <ArrowRight className="h-4 w-4" />
                    </a>
                </div>
            </div>
        </div>
    );
}

/** "Still stuck?": the portal for someone signed in, an account for someone who is not, and support. */
export function GuideFooter({ portalHref }: { portalHref: string | null }): ReactElement {
    return (
        <footer className="pb-10">
            <div className="flex flex-col gap-4 rounded-xl border border-border bg-card p-6 md:flex-row md:items-center md:justify-between">
                <div>
                    <p className="font-semibold text-foreground">Still stuck?</p>
                    <p className="mt-1 text-sm text-muted-foreground">Write to our team and a person answers.</p>
                </div>
                <div className="flex items-center gap-2">
                    <a href={portalHref ?? '/register'} className={SOLID_LINK}>
                        {portalHref ? 'Open your portal' : 'Create account'} <ArrowRight className="h-4 w-4" />
                    </a>
                    <a className={OUTLINE_LINK} href="/support">
                        Contact support
                    </a>
                </div>
            </div>
        </footer>
    );
}
