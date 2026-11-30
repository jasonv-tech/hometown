import { useMemo, type ReactElement } from 'react';
import { ArrowRight, TrendingUp } from 'lucide-react';
import HomieSays from './HomieSays';
import type { OnboardingProgress, ScreenProps } from './types';

/** The plan behind the goal: the average rate, the hours it takes, and jobs of two hours each. */
const calculateProjection = (progress: OnboardingProgress) => {
    const monthlyGoal = progress.monthly_income_goal || 4000;
    const rates = Object.values(progress.skill_pricing ?? {})
        .map((value) => Number(value))
        .filter((value) => !Number.isNaN(value));
    const avgRate = rates.length ? rates.reduce((sum, rate) => sum + rate, 0) / rates.length : 50;
    const hoursPerMonth = monthlyGoal / (avgRate || 1);
    const hoursPerWeek = hoursPerMonth / 4;
    const jobsPerWeek = Math.max(1, Math.ceil(hoursPerWeek / 2));
    const yearlyProjection = monthlyGoal * 12;

    return {
        monthlyGoal,
        avgRate: Math.round(avgRate),
        hoursPerMonth: Math.round(hoursPerMonth),
        hoursPerWeek: Math.round(hoursPerWeek),
        jobsPerWeek,
        yearlyProjection,
    };
};

function Figure({ label, value, note }: { label: string; value: string; note: string }): ReactElement {
    return (
        <div className="rounded-xl border border-border bg-card p-4">
            <p className="text-xs text-muted-foreground uppercase">{label}</p>
            <p className="mt-2 text-3xl font-bold text-foreground">{value}</p>
            <p className="mt-1 text-sm text-muted-foreground">{note}</p>
        </div>
    );
}

function Line({ label, value }: { label: string; value: string }): ReactElement {
    return (
        <div className="flex items-center justify-between">
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className="text-lg font-semibold text-foreground">{value}</p>
        </div>
    );
}

export default function Screen11Projection({ progress, onNext }: ScreenProps): ReactElement {
    const projection = useMemo(() => calculateProjection(progress), [progress]);

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-4xl">
                <HomieSays
                    note={
                        <div className="mt-3 flex items-center space-x-2 text-sm text-muted-foreground">
                            <TrendingUp className="h-4 w-4" />
                            <span>Strategy is recalculated as your rates, skills, or XP evolve.</span>
                        </div>
                    }
                >
                    Here’s the plan Homie will follow to help you reach your monthly goal. You can tweak prices or
                    availability anytime.
                </HomieSays>

                <div className="mb-8 grid gap-4 md:grid-cols-3">
                    <Figure
                        label="Monthly target"
                        value={`$${projection.monthlyGoal.toLocaleString()}`}
                        note="Matches the ambition you set earlier"
                    />
                    <Figure
                        label="Avg hourly rate"
                        value={`$${String(projection.avgRate)}`}
                        note="Based on your skill pricing"
                    />
                    <Figure
                        label="Jobs per week"
                        value={String(projection.jobsPerWeek)}
                        note="Assuming 2 hours per job"
                    />
                </div>

                <div className="mb-8 space-y-4 rounded-xl border border-border bg-muted p-6">
                    <Line label="Hours per week" value={`${String(projection.hoursPerWeek)} hrs`} />
                    <Line label="Hours per month" value={`${String(projection.hoursPerMonth)} hrs`} />
                    <Line label="Yearly projection" value={`$${projection.yearlyProjection.toLocaleString()}`} />
                </div>

                <p className="mb-8 text-center text-sm text-muted-foreground">
                    Homie will keep tracking this plan in the portal. When opportunities exceed your limits, we
                    re-prioritize automatically.
                </p>

                <button
                    type="button"
                    onClick={() => void onNext({ current_screen: 12 })}
                    className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                >
                    <span>Looks good - continue</span>
                    <ArrowRight className="h-5 w-5" />
                </button>
            </div>
        </div>
    );
}
