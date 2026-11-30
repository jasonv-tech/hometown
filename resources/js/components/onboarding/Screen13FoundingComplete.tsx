import type { ReactElement } from 'react';
import { ArrowRight, Star, Award, CheckCircle, Clock } from 'lucide-react';
import type { ScreenProps } from './types';

function Highlights({ trade }: { trade: string }): ReactElement {
    return (
        <div className="grid gap-4 md:grid-cols-3">
            <div className="rounded-xl border border-border bg-muted p-5 text-left">
                <Award className="mb-3 h-5 w-5 text-muted-foreground" />
                <p className="text-sm text-muted-foreground uppercase">Main trade</p>
                <p className="text-lg font-semibold text-foreground">{trade}</p>
            </div>
            <div className="rounded-xl border border-border bg-muted p-5 text-left">
                <CheckCircle className="mb-3 h-5 w-5 text-emerald-600" />
                <p className="text-sm text-muted-foreground uppercase">Points</p>
                <p className="text-lg font-semibold text-foreground">+500 XP for finishing setup</p>
            </div>
            <div className="rounded-xl border border-border bg-muted p-5 text-left">
                <Star className="mb-3 h-5 w-5 text-foreground" />
                <p className="text-sm text-muted-foreground uppercase">Your story</p>
                {/* Kept with the setup; no public page shows it. */}
                <p className="text-lg font-semibold text-foreground">Saved with your setup</p>
            </div>
        </div>
    );
}

/** The pro can book their own jobs now; customers can book them once the team verifies the business. */
function PendingReview(): ReactElement {
    return (
        <div className="rounded-xl border-2 border-border bg-muted p-5 text-left dark:border-amber-900/50 dark:bg-amber-950/30">
            <div className="flex items-start gap-3">
                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-muted dark:bg-amber-900/50">
                    <Clock className="h-5 w-5 text-amber-600 dark:text-amber-400" />
                </div>
                <div>
                    <p className="font-semibold text-orange-700 dark:text-amber-200">
                        Our team is reviewing your business
                    </p>
                    <p className="mt-1 text-sm text-orange-700 dark:text-amber-300">
                        We’ll email you when we’re done, and then customers can book you. In the meantime you can
                        schedule your own jobs.
                    </p>
                </div>
            </div>
        </div>
    );
}

export default function Screen13FoundingComplete({ progress, onNext, user, company }: ScreenProps): ReactElement {
    const mission = progress.mission_statement || 'Your story is ready to inspire the next client.';
    const isPending = user?.contractor_status === 'pending';

    const handleFinish = () => {
        void onNext({
            current_screen: 13,
            complete_onboarding: true,
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-4xl space-y-3 text-center">
                <div className="flex flex-col items-center space-y-4">
                    <div className="flex h-16 w-16 items-center justify-center rounded-full bg-portal-accent">
                        <Star className="h-8 w-8 text-portal-accent-fg" />
                    </div>
                    <h1 className="text-4xl font-bold text-foreground">You’re set up</h1>
                    <p className="max-w-2xl text-muted-foreground">
                        Homie has what it needs to book work for you. Customers can book you once our team verifies your
                        business.
                    </p>
                </div>

                <Highlights trade={company?.primary_specialty || 'Several trades'} />

                <div className="rounded-xl border border-border bg-muted p-6 text-left">
                    <p className="mb-2 text-xs text-muted-foreground uppercase">In your words</p>
                    <p className="text-lg text-muted-foreground italic">“{mission}”</p>
                </div>

                {isPending && <PendingReview />}

                <button
                    type="button"
                    onClick={handleFinish}
                    className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                >
                    <span>Open your dashboard</span>
                    <ArrowRight className="h-5 w-5" />
                </button>

                <p className="text-xs text-muted-foreground">You can change any of this later in your account.</p>
            </div>
        </div>
    );
}
