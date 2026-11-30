import type { ReactElement, ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { ArrowRight, Shield, Clock, Star, Users, Zap, Phone, MapPin } from 'lucide-react';
import PublicLayout from '@/layouts/PublicLayout';
import { SectionWrapper } from '@/components/shared/SectionWrapper';
import { readJson } from '@/lib/json';
import { AppShowcase } from '@/web/components/landing/AppShowcase';

const FIVE = [1, 2, 3, 4, 5];

interface Stats {
    contractors: number;
    jobs: number;
    reviews: number;
}

/** The platform's public counts; zeros until they arrive, or when they can't. */
function usePublicStats(): Stats {
    const [stats, setStats] = useState<Stats>({ contractors: 0, jobs: 0, reviews: 0 });
    useEffect(() => {
        const load = async (): Promise<void> => {
            try {
                const res = await fetch('/api/public/stats');
                if (!res.ok) return;
                const data = await readJson<{
                    active_contractors?: number;
                    quests_completed?: number;
                    xp_earned?: number;
                }>(res);
                setStats({
                    contractors: data.active_contractors ?? 0,
                    jobs: data.quests_completed ?? 0,
                    reviews: data.xp_earned ?? 0,
                });
            } catch {
                // The counts stay at zero.
            }
        };
        void load();
    }, []);
    return stats;
}

function Hero({ stats }: { stats: Stats }): ReactElement {
    return (
        <section className="px-4 pt-16 pb-20 sm:px-6 sm:pt-24 sm:pb-32 lg:px-8">
            <div>
                <div className="mx-auto max-w-5xl text-center">
                    <div className="mb-6 inline-flex items-center gap-2 rounded-full border border-border bg-muted px-4 py-1.5 text-sm text-muted-foreground">
                        <MapPin className="h-3.5 w-3.5" />
                        Serving the Gulf Coast, Mississippi
                    </div>
                    <h1 className="text-5xl font-semibold tracking-tight text-foreground sm:text-6xl lg:text-7xl">
                        Home services,
                        <br />
                        simplified.
                    </h1>
                    <p className="mx-auto mt-8 max-w-2xl text-xl leading-relaxed text-muted-foreground sm:text-2xl">
                        Find trusted local professionals for any home project. Book online, get matched instantly, and
                        pay only for the work done.
                    </p>
                    <div className="mt-12 flex flex-col items-center justify-center gap-4 sm:flex-row">
                        <a
                            href="/register"
                            className="inline-flex items-center gap-2 rounded-lg bg-primary px-8 py-4 text-lg font-medium text-primary-foreground transition-all hover:bg-[#D3AA2C] hover:shadow-md"
                        >
                            Find a pro near you
                            <ArrowRight className="h-5 w-5" />
                        </a>
                        <a
                            href="/chat"
                            className="inline-flex items-center gap-2 rounded-lg border border-border bg-background px-8 py-4 text-lg font-medium text-foreground transition-all hover:bg-muted hover:shadow-sm"
                        >
                            Chat with Homie
                        </a>
                    </div>
                </div>

                {/* Stats */}
                <div className="mx-auto mt-20 grid max-w-4xl grid-cols-1 gap-px overflow-hidden rounded-xl border border-border bg-border sm:grid-cols-3">
                    <StatBlock label="Active Contractors" value={stats.contractors} />
                    <StatBlock label="Jobs Completed" value={stats.jobs} />
                    <StatBlock label="5-Star Reviews" value={stats.reviews} />
                </div>
            </div>
        </section>
    );
}

function HowItWorks(): ReactElement {
    return (
        <SectionWrapper muted>
            <div className="mx-auto max-w-3xl text-center">
                <h2 className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl">How it works</h2>
                <p className="mt-4 text-lg text-muted-foreground">Three simple steps to get your project done.</p>
            </div>

            <div className="mx-auto mt-16 grid max-w-5xl gap-8 sm:grid-cols-3">
                <StepCard
                    number="1"
                    title="Tell us what you need"
                    description="Describe your project through our smart chat or browse available services. Upload photos for more accurate matching."
                />
                <StepCard
                    number="2"
                    title="Get matched instantly"
                    description="Our system connects you with vetted, available contractors in your area. Compare ratings, prices, and availability."
                />
                <StepCard
                    number="3"
                    title="Book and get it done"
                    description="Schedule at your convenience, track progress in real time, and pay the contractor directly when the job is complete."
                />
            </div>
        </SectionWrapper>
    );
}

function Features(): ReactElement {
    return (
        <SectionWrapper>
            <div className="mx-auto max-w-3xl text-center">
                <h2 className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl">
                    Why homeowners choose us
                </h2>
                <p className="mt-4 text-lg text-muted-foreground">
                    We handle the hard part so you can focus on what matters.
                </p>
            </div>

            <div className="mx-auto mt-16 grid max-w-6xl gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <FeatureCard
                    icon={<Shield className="h-5 w-5 text-foreground" />}
                    title="Vetted Professionals"
                    description="Every contractor is verified and reviewed. You see real ratings from real customers before you book."
                />
                <FeatureCard
                    icon={<Clock className="h-5 w-5 text-foreground" />}
                    title="Instant Matching"
                    description="Describe your project and get matched with available pros in your area within minutes, not days."
                />
                <FeatureCard
                    icon={<Star className="h-5 w-5 text-foreground" />}
                    title="Transparent Pricing"
                    description="No hidden fees. See estimated costs upfront. Pay the contractor directly for the work done."
                />
                <FeatureCard
                    icon={<Zap className="h-5 w-5 text-foreground" />}
                    title="Smart Scheduling"
                    description="Our smart system handles availability, reminders, and rescheduling so nothing falls through the cracks."
                />
                <FeatureCard
                    icon={<Users className="h-5 w-5 text-foreground" />}
                    title="100% Earnings for Pros"
                    description="Contractors keep every dollar they earn. No commissions, no middleman fees. Just honest work, honestly paid."
                />
                <FeatureCard
                    icon={<Phone className="h-5 w-5 text-foreground" />}
                    title="Direct Communication"
                    description="Message your contractor directly through the platform. Track project updates and share photos in real time."
                />
            </div>
        </SectionWrapper>
    );
}

function SocialProof(): ReactElement {
    return (
        <SectionWrapper muted>
            <div className="mx-auto max-w-4xl text-center">
                <h2 className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl">
                    Trusted by homeowners across the Gulf Coast
                </h2>
                <p className="mt-4 text-lg text-muted-foreground">
                    Real people, real results. See what our community has to say.
                </p>
                <div className="mt-12 grid gap-6 sm:grid-cols-3">
                    <TestimonialCard
                        quote="Found a great plumber in minutes. The whole process was smooth and the price was exactly what was quoted."
                        name="Sarah M."
                        who="Homeowner, Gulfport"
                    />
                    <TestimonialCard
                        quote="As a contractor, I love that I keep 100% of what I earn. The scheduling tools save me hours every week."
                        name="Marcus J."
                        who="Licensed Electrician"
                    />
                    <TestimonialCard
                        quote="Finally a platform that actually works for both sides. Easy to book, easy to communicate, fair pricing."
                        name="Angela R."
                        who="Homeowner, Biloxi"
                    />
                </div>
            </div>
        </SectionWrapper>
    );
}

function StartCta(): ReactElement {
    return (
        <SectionWrapper>
            <div className="mx-auto max-w-3xl rounded-2xl bg-primary px-8 py-16 text-center sm:px-16">
                <h2 className="text-3xl font-semibold text-primary-foreground sm:text-4xl">Ready to get started?</h2>
                <p className="mt-4 text-lg text-primary-foreground/80">
                    Join thousands of homeowners and contractors on our platform. It's free to sign up.
                </p>
                <div className="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                    <a
                        href="/register"
                        className="inline-flex items-center gap-2 rounded-lg bg-background px-8 py-4 text-lg font-medium text-foreground transition-all hover:bg-background/90 hover:shadow-md"
                    >
                        Get started for free
                        <ArrowRight className="h-5 w-5" />
                    </a>
                    <a
                        href="/pricing"
                        className="inline-flex items-center gap-2 text-lg font-medium text-primary-foreground/80 underline underline-offset-4 hover:text-primary-foreground"
                    >
                        See our pricing
                    </a>
                </div>
            </div>
        </SectionWrapper>
    );
}

export default function SplashPage(): ReactElement {
    const stats = usePublicStats();
    return (
        <PublicLayout>
            <Hero stats={stats} />
            <HowItWorks />
            <Features />
            <SocialProof />
            {/* App download banner + store badges + screenshot slider */}
            <AppShowcase />
            <StartCta />
        </PublicLayout>
    );
}

function StatBlock({ label, value }: { label: string; value: number }): ReactElement {
    return (
        <div className="bg-background px-8 py-8 text-center">
            <p className="text-4xl font-bold tracking-tight text-foreground sm:text-5xl">{value.toLocaleString()}+</p>
            <p className="mt-2 text-base text-muted-foreground">{label}</p>
        </div>
    );
}

function StepCard({
    number,
    title,
    description,
}: {
    number: string;
    title: string;
    description: string;
}): ReactElement {
    return (
        <div className="text-center">
            <div className="mx-auto mb-6 flex h-12 w-12 items-center justify-center rounded-full bg-primary text-lg font-semibold text-primary-foreground">
                {number}
            </div>
            <h3 className="text-xl font-semibold text-foreground">{title}</h3>
            <p className="mt-3 text-base leading-relaxed text-muted-foreground">{description}</p>
        </div>
    );
}

function FeatureCard({
    icon,
    title,
    description,
}: {
    icon: ReactNode;
    title: string;
    description: string;
}): ReactElement {
    return (
        <div className="rounded-xl border border-border bg-background p-8">
            <div className="mb-4 inline-flex rounded-lg bg-accent p-3">{icon}</div>
            <h3 className="text-lg font-semibold text-foreground">{title}</h3>
            <p className="mt-3 text-base leading-relaxed text-muted-foreground">{description}</p>
        </div>
    );
}

function TestimonialCard({ quote, name, who }: { quote: string; name: string; who: string }): ReactElement {
    return (
        <div className="rounded-xl border border-border bg-background p-8 text-left">
            <div className="mb-4 flex gap-1 text-primary">
                {FIVE.map((n) => (
                    <Star key={n} className="h-4 w-4 fill-current" />
                ))}
            </div>
            <p className="text-base leading-relaxed text-foreground">{quote}</p>
            <div className="mt-6 border-t border-border pt-4">
                <p className="text-sm font-medium text-foreground">{name}</p>
                <p className="text-sm text-muted-foreground">{who}</p>
            </div>
        </div>
    );
}
