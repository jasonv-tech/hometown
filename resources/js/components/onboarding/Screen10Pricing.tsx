import { useState, type FormEvent, type ReactElement } from 'react';
import { ArrowRight, DollarSign } from 'lucide-react';
import HomieSays, { Loading, ScreenError, SkillTitle } from './HomieSays';
import { usePickedSkills, type PickedSkill } from './usePickedSkills';
import type { ScreenProps } from './types';

function RateRow({
    skill,
    rate,
    onRate,
}: {
    skill: PickedSkill;
    rate: number | string | undefined;
    onRate: (value: string) => void;
}): ReactElement {
    const inputId = `rate-${String(skill.id)}`;
    return (
        <div className="flex items-center gap-4 rounded-xl border border-border bg-muted p-4">
            <div className="flex-1">
                <SkillTitle icon={skill.icon} name={skill.name} specialty={skill.specialty} />
            </div>
            <div className="w-48">
                <label htmlFor={inputId} className="text-xs text-muted-foreground uppercase">
                    Hourly rate (USD)
                </label>
                <div className="relative mt-1">
                    <span className="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground">$</span>
                    <input
                        id={inputId}
                        type="number"
                        min="15"
                        max="500"
                        value={rate ?? ''}
                        onChange={(e) => {
                            onRate(e.target.value);
                        }}
                        className="w-full rounded-xl border border-border bg-muted py-2 pr-3 pl-7 text-foreground"
                        placeholder="75"
                    />
                </div>
            </div>
        </div>
    );
}

export default function Screen10Pricing({ progress, onNext }: ScreenProps): ReactElement {
    const picked = usePickedSkills(progress.selected_skills);
    const [rates, setRates] = useState<Record<string, number | string | undefined>>(progress.skill_pricing ?? {});

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        void onNext({ current_screen: 11, skill_pricing: rates });
    };

    if (picked.loading) return <Loading />;

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-5xl">
                <HomieSays
                    note={
                        <div className="mt-3 flex items-center space-x-2 text-sm text-muted-foreground">
                            <DollarSign className="h-4 w-4" />
                            <span>You can update pricing anytime inside your account.</span>
                        </div>
                    }
                >
                    Set your hourly rate for each service. We’ll use this to calculate proposals, XP rewards, and income
                    projections.
                </HomieSays>
                <ScreenError message={picked.failed ? 'We could not load your specialties.' : ''} />

                <form onSubmit={handleSubmit} className="space-y-4">
                    {picked.skills.map((skill) => (
                        <RateRow
                            key={skill.id}
                            skill={skill}
                            rate={rates[skill.id]}
                            onRate={(value) => {
                                setRates((prev) => ({ ...prev, [skill.id]: value }));
                            }}
                        />
                    ))}

                    <button
                        type="submit"
                        className="mt-6 flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                    >
                        <span>Save pricing</span>
                        <ArrowRight className="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    );
}
