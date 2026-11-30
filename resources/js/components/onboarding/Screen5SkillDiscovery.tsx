import { useCallback, useEffect, useState, type FormEvent, type ReactElement } from 'react';
import { ArrowRight, Layers, Star, AlertTriangle } from 'lucide-react';
import { readJson } from '@/lib/json';
import type { ScreenProps } from './types';

interface Subtype {
    id: number;
    name: string;
    tags?: string[] | null;
}

interface Specialty {
    id: number;
    name: string;
    icon?: string | null;
    subtypes?: Subtype[] | null;
}

/** The trades and their services, and which trade's services are on screen. */
function useSpecialties() {
    const [specialties, setSpecialties] = useState<Specialty[]>([]);
    const [activeId, setActiveId] = useState<number | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    const load = useCallback(async () => {
        setLoading(true);
        try {
            const response = await fetch('/api/specialties');
            if (!response.ok) throw new Error('Unable to load specialties');
            const data = await readJson<Specialty[]>(response);
            setSpecialties(data);
            setActiveId(data[0]?.id ?? null);
            setError('');
        } catch {
            setError('We couldn’t load the trades. Try again in a minute.');
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        const first = setTimeout(() => void load(), 0);
        return () => {
            clearTimeout(first);
        };
    }, [load]);

    const active = specialties.find((spec) => spec.id === activeId);
    return { specialties, activeId, setActiveId, active, loading, error, load };
}

function Centered({ children }: { children: ReactElement }): ReactElement {
    return <div className="flex min-h-screen items-center justify-center px-6">{children}</div>;
}

function LoadFailed({ error, onRetry }: { error: string; onRetry: () => void }): ReactElement {
    return (
        <Centered>
            <div className="max-w-lg rounded-xl border border-red-500/20 bg-red-500/10 p-8 text-center">
                <AlertTriangle className="mx-auto mb-4 h-10 w-10 text-red-400" />
                <h2 className="mb-2 text-xl font-semibold text-foreground">No data available</h2>
                <p className="text-sm text-red-400">{error}</p>
                <button
                    type="button"
                    onClick={onRetry}
                    className="mt-6 rounded-xl border border-border bg-muted px-6 py-3 text-foreground transition hover:bg-accent"
                >
                    Retry
                </button>
            </div>
        </Centered>
    );
}

function NoSpecialties(): ReactElement {
    return (
        <Centered>
            <div className="max-w-lg rounded-xl border border-border bg-muted/60 p-8 text-center">
                <Layers className="mx-auto mb-4 h-10 w-10 text-muted-foreground" />
                <h2 className="mb-2 text-xl font-semibold text-foreground">No specialties yet</h2>
                <p className="text-sm text-muted-foreground">
                    Ask the Hometown team to seed the base specialties before you continue onboarding.
                </p>
            </div>
        </Centered>
    );
}

function TradeButton({
    spec,
    isActive,
    selected,
    onPick,
}: {
    spec: Specialty;
    isActive: boolean;
    selected: number[];
    onPick: () => void;
}): ReactElement {
    const subtypes = spec.subtypes ?? [];
    const selectedCount = subtypes.filter((sub) => selected.includes(sub.id)).length;
    return (
        <button
            type="button"
            onClick={onPick}
            className={`w-full rounded-xl border p-4 text-left transition-all ${
                isActive
                    ? 'border-primary bg-accent text-foreground'
                    : 'border-border bg-muted text-muted-foreground hover:border-border'
            }`}
        >
            <div className="flex items-center justify-between">
                <div className="flex items-center space-x-2">
                    <span className="text-2xl">{spec.icon || '⚡'}</span>
                    <span className="font-semibold">{spec.name}</span>
                </div>
                <span className="text-xs tracking-wide uppercase">{subtypes.length} services</span>
            </div>
            {selectedCount > 0 && <p className="mt-2 text-xs text-foreground">{selectedCount} selected</p>}
        </button>
    );
}

function ServiceButton({
    subtype,
    isSelected,
    onToggle,
}: {
    subtype: Subtype;
    isSelected: boolean;
    onToggle: () => void;
}): ReactElement {
    const tags = subtype.tags ?? [];
    return (
        <button
            type="button"
            onClick={onToggle}
            aria-pressed={isSelected}
            className={`rounded-xl border-2 p-4 text-left transition-all ${
                isSelected
                    ? 'border-primary bg-accent text-foreground shadow-sm'
                    : 'border-border bg-muted text-muted-foreground hover:border-border'
            }`}
        >
            <div className="flex items-start justify-between">
                <div>
                    <p className="font-semibold">{subtype.name}</p>
                    {tags.length > 0 && <p className="mt-1 text-xs text-muted-foreground">{tags.join(' • ')}</p>}
                </div>
                {isSelected && <Star className="h-5 w-5 flex-shrink-0 text-foreground" />}
            </div>
        </button>
    );
}

function Services({
    subtypes,
    selected,
    onToggle,
}: {
    subtypes: Subtype[];
    selected: number[];
    onToggle: (id: number) => void;
}): ReactElement {
    if (subtypes.length === 0) {
        return (
            <div className="rounded-xl border border-border bg-muted p-8 text-center text-muted-foreground">
                We have not loaded detailed services for this class yet. Pick another one or let us know.
            </div>
        );
    }
    return (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            {subtypes.map((subtype) => (
                <ServiceButton
                    key={subtype.id}
                    subtype={subtype}
                    isSelected={selected.includes(subtype.id)}
                    onToggle={() => {
                        onToggle(subtype.id);
                    }}
                />
            ))}
        </div>
    );
}

export default function Screen5SkillDiscovery({ progress, onNext }: ScreenProps): ReactElement {
    const trades = useSpecialties();
    const [selected, setSelected] = useState<number[]>(() => (progress.selected_skills ?? []).map(Number));

    const toggle = (id: number): void => {
        setSelected((prev) => (prev.includes(id) ? prev.filter((existing) => existing !== id) : [...prev, id]));
    };
    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (selected.length === 0) {
            alert('Please select at least one skill to continue.');
            return;
        }
        void onNext({ current_screen: 6, selected_skills: selected });
    };

    if (trades.loading) {
        return (
            <div className="flex min-h-screen items-center justify-center">
                <div className="text-foreground">Loading skills…</div>
            </div>
        );
    }
    if (trades.error) return <LoadFailed error={trades.error} onRetry={() => void trades.load()} />;
    if (trades.specialties.length === 0) return <NoSpecialties />;

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-5xl">
                <div className="mb-6 flex items-start space-x-4">
                    <div className="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-portal-accent">
                        <Star className="h-6 w-6 text-portal-accent-fg" />
                    </div>
                    <div className="flex-1 rounded-xl rounded-tl-none border border-border bg-card p-6 shadow-sm">
                        <p className="text-lg text-foreground">
                            What skills do you offer? Choose a main class first, then the specific services.
                        </p>
                        <p className="mt-2 text-sm text-muted-foreground">
                            You can select multiple services. This powers your listings, quests, and pricing
                            suggestions.
                        </p>
                    </div>
                </div>

                <form onSubmit={handleSubmit} className="space-y-3">
                    {selected.length > 0 && (
                        <div className="rounded-xl border border-border bg-accent p-4 text-center">
                            <p className="font-medium text-foreground">
                                {selected.length} skill{selected.length !== 1 ? 's' : ''} selected
                            </p>
                        </div>
                    )}

                    <div className="grid gap-3 lg:grid-cols-[280px,1fr]">
                        <div className="space-y-3 rounded-xl border border-border bg-muted p-4">
                            {trades.specialties.map((spec) => (
                                <TradeButton
                                    key={spec.id}
                                    spec={spec}
                                    isActive={spec.id === trades.activeId}
                                    selected={selected}
                                    onPick={() => {
                                        trades.setActiveId(spec.id);
                                    }}
                                />
                            ))}
                        </div>
                        <div className="space-y-4">
                            <Services subtypes={trades.active?.subtypes ?? []} selected={selected} onToggle={toggle} />
                        </div>
                    </div>

                    <button
                        type="submit"
                        disabled={selected.length === 0}
                        className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span>Continue</span>
                        <ArrowRight className="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    );
}
