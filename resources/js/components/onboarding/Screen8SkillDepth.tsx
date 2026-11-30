import { useState, type FormEvent, type ReactElement } from 'react';
import { ArrowRight, Gauge } from 'lucide-react';
import HomieSays, { Loading, ScreenError, SkillTitle } from './HomieSays';
import { usePickedSkills, type PickedSkill, type PickedSkills } from './usePickedSkills';
import type { ScreenProps } from './types';

const LEVELS = [
    {
        id: 'starter',
        label: 'Starter',
        description: 'Newer to this craft but excited to learn',
        color: 'text-muted-foreground',
    },
    { id: 'solid', label: 'Solid', description: 'Comfortable handling most jobs solo', color: 'text-foreground' },
    {
        id: 'expert',
        label: 'Expert',
        description: 'Specialist others call when jobs get tricky',
        color: 'text-foreground',
    },
];

function LevelPicker({
    skill,
    current,
    onPick,
}: {
    skill: PickedSkill;
    current: string | undefined;
    onPick: (level: string) => void;
}): ReactElement {
    return (
        <div className="rounded-xl border border-border bg-muted p-4">
            <div className="mb-4 flex items-center justify-between">
                <SkillTitle icon={skill.icon} name={skill.name} specialty={skill.specialty} />
                <span className="text-sm text-muted-foreground">
                    Current: {current ? current.toUpperCase() : 'Not set'}
                </span>
            </div>
            <div className="grid gap-3 md:grid-cols-3">
                {LEVELS.map((level) => {
                    const active = current === level.id;
                    return (
                        <button
                            key={level.id}
                            type="button"
                            aria-pressed={active}
                            onClick={() => {
                                onPick(level.id);
                            }}
                            className={`rounded-xl border-2 p-4 text-left transition-all ${
                                active
                                    ? 'border-primary bg-accent text-foreground shadow-sm'
                                    : 'border-border bg-muted text-muted-foreground hover:bg-accent'
                            }`}
                        >
                            <p className={`font-semibold ${active ? 'text-foreground' : level.color}`}>{level.label}</p>
                            <p className="mt-1 text-xs text-muted-foreground">{level.description}</p>
                        </button>
                    );
                })}
            </div>
        </div>
    );
}

function errorOf(picked: PickedSkills): string {
    if (picked.failed) return 'We could not load your skills. Please refresh.';
    return picked.skills.length === 0 ? 'Please select at least one skill in the previous step.' : '';
}

export default function Screen8SkillDepth({ progress, onNext }: ScreenProps): ReactElement {
    const picked = usePickedSkills(progress.selected_skills);
    const [levels, setLevels] = useState<Record<string, string | undefined>>(progress.skill_experience_levels ?? {});

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (picked.skills.length === 0) return;
        void onNext({ current_screen: 9, skill_experience_levels: levels });
    };

    if (picked.loading) return <Loading />;

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-5xl">
                <HomieSays
                    note={
                        <div className="mt-3 flex items-center space-x-2 text-sm text-muted-foreground">
                            <Gauge className="h-4 w-4" />
                            <span>Customers see your reviews and finished jobs on your public page.</span>
                        </div>
                    }
                >
                    How deep is your experience for each craft? This helps me assign difficulty, XP rewards, and
                    recommended pricing.
                </HomieSays>
                <ScreenError message={errorOf(picked)} />

                <form onSubmit={handleSubmit} className="space-y-4">
                    {picked.skills.map((skill) => (
                        <LevelPicker
                            key={skill.id}
                            skill={skill}
                            current={levels[skill.id]}
                            onPick={(level) => {
                                setLevels((prev) => ({ ...prev, [skill.id]: level }));
                            }}
                        />
                    ))}

                    <button
                        type="submit"
                        className="mt-6 flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                    >
                        <span>Lock my mastery levels</span>
                        <ArrowRight className="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    );
}
