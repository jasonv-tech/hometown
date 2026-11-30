import { useState, type ReactElement } from 'react';
import {
    Camera,
    MessageSquare,
    Brain,
    CheckCircle2,
    Hammer,
    UserCheck,
    CalendarClock,
    Network,
    Star,
} from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { Reveal } from '@/components/shared/Reveal';
import { TradesGrid } from '@/web/components/landing/TradesGrid';
import { SocialNetworkSection } from '@/web/components/landing/SocialNetworkSection';
import { HomieFloatingChat } from '@/web/components/landing/HomieFloatingChat';
import { AudienceToggle, type Audience } from '@/web/components/landing/AudienceToggle';
import { AiSection, ContractorExtras, FinalCta, HomeownerExtras } from '@/web/components/landing/HowItWorksSections';

interface FlowStep {
    title: string;
    body: string;
    icon: React.ComponentType<{ className?: string | undefined }>;
}

const flows: Record<Audience, FlowStep[]> = {
    contractor: [
        {
            title: 'Sign up free',
            body: 'Create your account with your name, business name, email, phone and a password. No card.',
            icon: Hammer,
        },
        {
            title: 'Use the CRM immediately',
            body: 'Schedule your own jobs, send quotes and invoices, message customers and keep your calendar. The CRM works the moment you sign up.',
            icon: Star,
        },
        {
            title: 'Submit ID verification',
            body: 'Upload your ID. A license and insurance help; send a W-9 only if our team asks. A person on our team reviews it and emails you when you’re approved.',
            icon: UserCheck,
        },
        {
            title: 'Set hours, trades & service area',
            body: 'Tell us your trades, your home ZIP, how far you travel and the hours you want to work. Customer bookings stay inside those hours.',
            icon: CalendarClock,
        },
        {
            title: 'Jobs land on your calendar',
            body: 'Customers describe what they need in the chat on the site, and Homie offers them your open times. New bookings land on your calendar for you to accept.',
            icon: CheckCircle2,
        },
        {
            title: 'Pass the jobs you can’t take',
            body: 'Pass a job to a pro in your network and note the commission you agreed on. The two of you settle it.',
            icon: Network,
        },
    ],
    homeowner: [
        {
            title: 'Send a photo and describe it',
            body: 'Add a picture of the problem and describe it in your own words.',
            icon: Camera,
        },
        {
            title: 'Get a price and times',
            body: 'Homie reads the photo and the description, sizes the job, and gives you a price range and the open times of a pro our team has verified who covers your ZIP.',
            icon: Brain,
        },
        {
            title: 'Pick a time and chat',
            body: 'Pick a slot. Message your pro directly. Share access notes, gate codes, or follow-up photos right in the same conversation.',
            icon: MessageSquare,
        },
        {
            title: 'Pay your pro directly',
            body: 'You pay your pro, not us; if they ask for a deposit, the quote shows it first. Rate the work, and book them again from your account.',
            icon: CheckCircle2,
        },
    ],
};

export default function HowItWorksPageV2(): ReactElement {
    const [audience, setAudience] = useState<Audience>('contractor');

    return (
        <div className="relative min-h-screen overflow-x-hidden bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
            >
                Skip to content
            </a>

            <GlassNavbar />

            <main id="main">
                <Hero audience={audience} setAudience={setAudience} />
                <FlowSection audience={audience} />
                {audience === 'contractor' ? <ContractorExtras /> : <HomeownerExtras />}
                <AiSection />
                <SocialNetworkSection />
                <TradesGrid />
                <FinalCta />
            </main>

            <FooterExtended />
            <HomieFloatingChat />
        </div>
    );
}

function Hero({ audience, setAudience }: { audience: Audience; setAudience: (a: Audience) => void }) {
    return (
        <section className="relative pt-32 pb-12 sm:pt-40">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="flex items-center justify-center">
                        <span className="inline-flex items-center gap-2 rounded-full border border-border bg-background px-3 py-1 text-xs font-medium text-muted-foreground">
                            <Star className="h-3.5 w-3.5 text-foreground" aria-hidden="true" />
                            How it works
                        </span>
                    </div>
                </Reveal>

                <Reveal delay={80}>
                    <h1 className="mx-auto mt-6 max-w-4xl text-center text-4xl font-semibold tracking-[-0.04em] text-foreground sm:text-6xl lg:text-7xl lg:leading-[1.04]">
                        From &ldquo;something is off&rdquo;
                        <span className="block text-muted-foreground">to &ldquo;fixed&rdquo;.</span>
                    </h1>
                </Reveal>

                <Reveal delay={160}>
                    <p className="mx-auto mt-6 max-w-2xl text-center text-lg leading-7 text-balance text-muted-foreground">
                        Choose pro or homeowner to see the steps.
                    </p>
                </Reveal>

                <Reveal delay={240}>
                    <div className="mt-10 flex items-center justify-center">
                        <AudienceToggle value={audience} onChange={setAudience} />
                    </div>
                </Reveal>
            </div>
        </section>
    );
}

function FlowSection({ audience }: { audience: Audience }) {
    const steps = flows[audience];
    return (
        <section className="py-20" aria-labelledby="flow-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <h2
                        id="flow-title"
                        className="text-center text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                    >
                        {audience === 'contractor' ? 'Your first day as a verified pro.' : 'Four steps to a booking.'}
                    </h2>
                </Reveal>

                <div className="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {steps.map((step, i) => {
                        const Icon = step.icon;
                        const stepNumber = String(i + 1).padStart(2, '0');
                        return (
                            <Reveal key={step.title} delay={i * 70}>
                                <div className="h-full rounded-2xl border border-border bg-card p-7 transition-colors hover:border-foreground/30">
                                    <div className="flex items-center justify-between">
                                        <p className="font-mono text-xs font-medium text-muted-foreground">
                                            {stepNumber}
                                        </p>
                                        <span className="inline-flex h-9 w-9 items-center justify-center rounded-full bg-foreground text-background">
                                            <Icon className="h-4 w-4" />
                                        </span>
                                    </div>
                                    <h3 className="mt-5 text-lg font-semibold tracking-tight text-foreground">
                                        {step.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-muted-foreground">{step.body}</p>
                                </div>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
