import type { ReactElement } from 'react';
import React, { useState } from 'react';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { IconArrowRight, IconCalendar, IconFileInvoice, IconStar, IconUserCircle } from '@/components/icons';
import type { PortalPageProps } from '@/types/user';
import { postAndFollow } from '@/lib/postAndFollow';
import { BenefitCard } from '@/web/components/shared/BenefitCard';

// What the free account gives a pro. Paid plans are sold in the app, so they get one line and a link.
const BENEFITS = [
    {
        icon: IconUserCircle,
        title: 'A public profile',
        description: 'Customers see your services, work area and reviews on your own page.',
    },
    { icon: IconCalendar, title: 'One calendar', description: 'Every job in one calendar, on the web and in the app.' },
    {
        icon: IconFileInvoice,
        title: 'Invoices',
        description:
            'Bill a job under your business name. Your customer gets it by email with a link to the PDF, and you see what is paid and what is due.',
    },
    { icon: IconStar, title: 'Reviews', description: 'Customers can review you after a finished job.' },
];

// The onboarding screens, grouped the way a pro would describe them.
const STEPS = [
    { title: 'About you', description: 'Your name, phone and home base.' },
    {
        title: 'Your trade',
        description: 'The services you offer, your experience, and the vehicles and tools you work with.',
    },
    { title: 'Hours and rates', description: 'When you work and what you charge for each service.' },
    { title: 'Review', description: 'Our team reviews your profile and emails you when customers can book you.' },
];

/** The business name, and the button that starts the pro setup with it. */
function StartSetup(): ReactElement {
    const [businessName, setBusinessName] = useState('');
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const handleStart = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setLoading(true);
        setError(null);
        const problem = await postAndFollow(
            '/portal/become-contractor/start',
            { business_name: businessName.trim() },
            'We couldn’t start your setup. Try again.',
        );
        if (problem !== '') {
            setError(problem);
            setLoading(false);
        }
    };

    return (
        <section aria-labelledby="start-heading" className="rounded-xl border border-border bg-card p-5 sm:p-6">
            <h2 id="start-heading" className="text-base font-semibold text-foreground">
                Start with your business name
            </h2>
            <p className="mt-1 text-sm text-muted-foreground">
                Customers see it on your quotes, invoices and profile. You can change it later.
            </p>
            <form
                onSubmit={(a) => void handleStart(a)}
                noValidate
                className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-start"
            >
                <div className="w-full sm:max-w-sm">
                    <Label htmlFor="business-name" className="sr-only">
                        Business name
                    </Label>
                    <Input
                        id="business-name"
                        name="business_name"
                        autoComplete="organization"
                        placeholder="Your business name"
                        value={businessName}
                        maxLength={120}
                        onChange={(e) => {
                            setBusinessName(e.target.value);
                        }}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={error ? 'business-name-error' : undefined}
                        className="h-10"
                    />
                    {error ? (
                        <p id="business-name-error" role="alert" className="mt-1.5 text-sm text-destructive">
                            {error}
                        </p>
                    ) : null}
                </div>
                <Button
                    type="submit"
                    disabled={loading || businessName.trim().length < 2}
                    className="h-10 gap-1.5 bg-portal-accent px-5 text-portal-accent-fg hover:opacity-90"
                >
                    {loading ? 'Starting…' : 'Start setup'}
                    {!loading ? <IconArrowRight size={16} stroke={2} /> : null}
                </Button>
            </form>
            <p className="mt-4 text-sm text-muted-foreground">
                Setup takes about 15 minutes, and you can stop and come back.
            </p>
        </section>
    );
}

export default function BecomeContractorPage({ user, profileContext }: PortalPageProps): ReactElement {
    return (
        // The portal's own shell and menu, like every portal page.
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="become-contractor"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="ACCOUNT"
            title="Become a pro"
            subtitle="Offer your services on Hometown Workforce. Your customer account stays as it is, and you switch between the two from the menu."
        >
            <StartSetup />

            <section aria-labelledby="included-heading" className="mt-8">
                <h2 id="included-heading" className="text-base font-semibold text-foreground">
                    Included with every pro account
                </h2>
                <div className="mt-4 grid gap-4 sm:grid-cols-2">
                    {BENEFITS.map((benefit) => (
                        <BenefitCard key={benefit.title} {...benefit} />
                    ))}
                </div>
                <p className="mt-4 text-sm text-muted-foreground">
                    Paid plans in the app add photo quotes and a business number where Homie answers your customers’
                    texts.{' '}
                    <a href="/faq/plan" className="font-medium text-foreground underline-offset-4 hover:underline">
                        See the plans
                    </a>
                </p>
            </section>

            <section
                aria-labelledby="steps-heading"
                className="mt-8 rounded-xl border border-border bg-card p-5 sm:p-6"
            >
                <h2 id="steps-heading" className="text-base font-semibold text-foreground">
                    How setup works
                </h2>
                <ol className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {STEPS.map((step, index) => (
                        <li key={step.title} className="flex gap-3">
                            <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-portal-accent-soft text-sm font-semibold text-foreground">
                                {index + 1}
                            </span>
                            <div className="min-w-0">
                                <h3 className="text-sm font-semibold text-foreground">{step.title}</h3>
                                <p className="mt-0.5 text-sm text-muted-foreground">{step.description}</p>
                            </div>
                        </li>
                    ))}
                </ol>
            </section>
        </PageShell>
    );
}
