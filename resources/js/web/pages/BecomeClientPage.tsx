import type React from 'react';
import { useState } from 'react';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { IconArrowRight, IconCalendar, IconHeart, IconMessageCircle2 } from '@/components/icons';
import type { User, ProfileContext } from '@/types/user';
import { postAndFollow } from '@/lib/postAndFollow';
import { BenefitCard } from '@/web/components/shared/BenefitCard';

// What a pro gets as a customer: hiring other pros for their own home.
const BENEFITS = [
    {
        icon: IconMessageCircle2,
        title: 'Ask Homie for a price',
        description: 'Describe a job at your own place and get a price range and open times from a verified pro.',
    },
    {
        icon: IconCalendar,
        title: 'Your own appointments',
        description: 'The jobs you book for yourself, apart from the ones you work.',
    },
    { icon: IconHeart, title: 'Pros you trust', description: 'Save the pros you like and book them again in one tap.' },
];

interface Props {
    user: User | null;
    profileContext: ProfileContext | null;
}

/** A pro adds a customer profile beside their business, and switches between the two from the menu. */
export default function BecomeClientPage({ user, profileContext }: Props): React.ReactElement {
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const start = async (): Promise<void> => {
        setLoading(true);
        setError(null);
        const problem = await postAndFollow(
            '/portal/become-client/start',
            null,
            'The customer profile could not be added. Try again.',
        );
        if (problem !== '') {
            setError(problem);
            setLoading(false);
        }
    };

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="become-client"
            eyebrow="ACCOUNT"
            title="Add a customer profile"
            subtitle="Hire other pros for your own home. Your business stays as it is, and you switch between the two from the menu."
        >
            <section
                aria-labelledby="start-heading"
                className="rounded-[var(--radius-card)] border border-border/80 bg-card p-5 shadow-[var(--surface-highlight),var(--shadow-tile)] sm:p-6"
            >
                <h2 id="start-heading" className="text-base font-semibold text-foreground">
                    Customer profile
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    Your business, its jobs and its settings stay as they are.
                </p>
                <div className="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center">
                    <Button onClick={() => void start()} loading={loading} className="h-10 gap-1.5 px-5">
                        {loading ? 'Adding…' : 'Add my customer profile'}
                        {!loading && <IconArrowRight size={16} stroke={2} />}
                    </Button>
                    {error && (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                </div>
            </section>

            <section aria-labelledby="included-heading" className="mt-8">
                <h2 id="included-heading" className="text-base font-semibold text-foreground">
                    What you can do as a customer
                </h2>
                <div className="mt-4 grid gap-4 sm:grid-cols-3">
                    {BENEFITS.map((benefit) => (
                        <BenefitCard key={benefit.title} {...benefit} />
                    ))}
                </div>
            </section>
        </PageShell>
    );
}
