import { useEffect, useRef, type ReactElement } from 'react';
import { Phone, MessageSquare, MapPin } from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { Reveal } from '@/components/shared/Reveal';
import { usePageProps } from '@/hooks/usePageProps';
import { ContactForm, useContactSubmission, type Honeypot, type Sender } from '@/web/components/contact/ContactForm';
import { ContactItem, SuccessState } from '@/web/components/contact/ContactParts';

function ContactHero(): ReactElement {
    return (
        <section className="relative pt-32 pb-24 sm:pt-40">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <p className="text-center text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        Contact
                    </p>
                </Reveal>
                <Reveal delay={80}>
                    <h1 className="mx-auto mt-4 max-w-3xl text-center text-4xl font-semibold tracking-[-0.04em] text-foreground sm:text-6xl md:text-7xl lg:leading-[1.02]">
                        Talk to
                        <span className="block text-muted-foreground">our team.</span>
                    </h1>
                </Reveal>
                <Reveal delay={160}>
                    <p className="mx-auto mt-6 max-w-2xl text-center text-lg leading-7 text-balance text-muted-foreground sm:text-xl">
                        Questions about the app, your account or a job. Your message goes straight to the people who run
                        Hometown Workforce.
                    </p>
                </Reveal>
            </div>
        </section>
    );
}

/** Where most answers already are, and the other ways to reach the team. */
function BeforeYouWrite(): ReactElement {
    return (
        <aside className="space-y-6 lg:col-span-2">
            <Reveal>
                <h2 id="contact-form-title" className="text-2xl font-semibold tracking-tight text-foreground">
                    Before you write us
                </h2>
                <p className="mt-3 text-sm leading-6 text-muted-foreground">
                    Most questions are answered on{' '}
                    <a
                        href="/how-it-works"
                        className="rounded font-medium text-foreground underline decoration-foreground/40 underline-offset-4 hover:decoration-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                    >
                        How it works
                    </a>{' '}
                    or{' '}
                    <a
                        href="/pricing"
                        className="rounded font-medium text-foreground underline decoration-foreground/40 underline-offset-4 hover:decoration-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                    >
                        Pricing
                    </a>
                    . For anything else, write to us here.
                </p>
            </Reveal>

            <Reveal delay={80}>
                <ul className="space-y-4">
                    <ContactItem icon={Phone} label="Phone" value="(601) 385-1449" href="tel:+16013851449" />
                    <ContactItem
                        icon={MessageSquare}
                        label="Book a service"
                        value="Describe the job on the home page and Homie finds you a pro"
                        href="/"
                    />
                    <ContactItem icon={MapPin} label="Office" value="Biloxi, MS" />
                </ul>
            </Reveal>
        </aside>
    );
}

export default function ContactPageV2(): ReactElement {
    const submission = useContactSubmission();
    const { state } = submission;
    const honeypot = usePageProps<Honeypot | null>('honeypot', null);
    const sender = usePageProps<Sender | null>('sender', null);
    const cardRef = useRef<HTMLDivElement>(null);

    // The form was scrolled to its button; the shorter answer that replaces it
    // would start under the header.
    useEffect(() => {
        if (state === 'success') cardRef.current?.scrollIntoView({ block: 'nearest' });
    }, [state]);

    return (
        <div className="relative min-h-screen overflow-x-hidden bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
            >
                Skip to content
            </a>

            <GlassNavbar />

            <main id="main" className="relative">
                <ContactHero />

                <section className="pb-24" aria-labelledby="contact-form-title">
                    <div className="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
                        <BeforeYouWrite />

                        <div className="lg:col-span-3">
                            <Reveal>
                                <div
                                    ref={cardRef}
                                    className="scroll-mt-24 rounded-3xl border border-border bg-card p-6 text-card-foreground shadow-sm sm:p-8"
                                >
                                    {state === 'success' ? (
                                        <SuccessState signedIn={sender !== null} onReset={submission.reset} />
                                    ) : (
                                        <ContactForm honeypot={honeypot} sender={sender} submission={submission} />
                                    )}
                                </div>
                            </Reveal>
                        </div>
                    </div>
                </section>
            </main>

            <FooterExtended />
        </div>
    );
}
