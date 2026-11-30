import { Fragment, useMemo, useState, type ReactElement } from 'react';
import { ArrowRight, Clock, Star } from 'lucide-react';
import type { AvailabilityMatrix, ScreenProps } from './types';

const DAYS = [
    { key: 'monday', label: 'Mon', iso: 1 },
    { key: 'tuesday', label: 'Tue', iso: 2 },
    { key: 'wednesday', label: 'Wed', iso: 3 },
    { key: 'thursday', label: 'Thu', iso: 4 },
    { key: 'friday', label: 'Fri', iso: 5 },
    { key: 'saturday', label: 'Sat', iso: 6 },
    { key: 'sunday', label: 'Sun', iso: 7 },
];

const HOURS = [...Array(14).keys()].map((idx) => 6 + idx); // 6 AM through 7 PM

const hourLabel = (hour: number) => {
    const suffix = hour >= 12 ? 'P' : 'A';
    const normalized = ((hour + 11) % 12) + 1;
    return `${String(normalized)}${suffix}`;
};

const WEEKEND = ['saturday', 'sunday'];

/** Every hour of the week, each set by the rule. */
function weekWhere(works: (day: string, hour: number) => boolean): AvailabilityMatrix {
    return Object.fromEntries(
        DAYS.map(({ key }) => [key, Object.fromEntries(HOURS.map((hour) => [hour, works(key, hour)]))]),
    );
}

const officeHours = (day: string, hour: number): boolean => hour >= 9 && hour < 17 && !WEEKEND.includes(day);

/** What the pro saved before, and office hours where they had not said. */
function startingWeek(existing: AvailabilityMatrix | null): AvailabilityMatrix {
    return weekWhere((day, hour) => existing?.[day]?.[hour] ?? officeHours(day, hour));
}

const presets: { id: string; label: string; week: () => AvailabilityMatrix }[] = [
    { id: 'weekday', label: '9-5 Weekdays', week: () => weekWhere(officeHours) },
    { id: 'fulltime', label: 'Full Time', week: () => weekWhere(() => true) },
    {
        id: 'weekend',
        label: 'Weekends Only',
        week: () => weekWhere((day, hour) => WEEKEND.includes(day) && hour >= 8 && hour < 16),
    },
    { id: 'clear', label: 'Clear All', week: () => weekWhere(() => false) },
];

/** Hours a week, and what they would bring at the pro's rates (75 an hour before any are set). */
function weekSummary(matrix: AvailabilityMatrix, pricing: Record<string, number | string> | null): string {
    const totalHours = DAYS.reduce((sum, { key }) => sum + HOURS.filter((hour) => matrix[key]?.[hour]).length, 0);
    if (totalHours === 0) return 'Mark at least a few hours so I know when to hunt for jobs.';
    const optimizedHours = Math.round(totalHours * 0.84);
    const rates = Object.values(pricing ?? {})
        .map(Number)
        .filter((value) => !Number.isNaN(value) && value > 0);
    const avgRate = rates.length ? rates.reduce((sum, rate) => sum + rate, 0) / rates.length : 75;
    const revenueLow = Math.round(optimizedHours * avgRate * 4 * 0.9);
    const revenueHigh = Math.round(optimizedHours * avgRate * 4 * 1.2);
    return `${String(totalHours)} hrs/week unlocked • ${String(optimizedHours)} hrs optimized • ≈ $${revenueLow.toLocaleString()} - $${revenueHigh.toLocaleString()} per month`;
}

function WeekGrid({
    matrix,
    onToggle,
}: {
    matrix: AvailabilityMatrix;
    onToggle: (day: string, hour: number) => void;
}): ReactElement {
    return (
        <div className="overflow-auto rounded-xl border border-border bg-muted p-4">
            <div
                className="grid gap-2"
                style={{ gridTemplateColumns: `80px repeat(${String(DAYS.length)}, minmax(60px, 1fr))` }}
            >
                <div />
                {DAYS.map((day) => (
                    <div key={day.key} className="text-center text-xs text-muted-foreground uppercase">
                        {day.label}
                    </div>
                ))}
                {HOURS.map((hour) => (
                    <Fragment key={`row-${String(hour)}`}>
                        <div className="pr-2 text-right text-xs text-muted-foreground">{hourLabel(hour)}</div>
                        {DAYS.map((day) => {
                            const active = matrix[day.key]?.[hour] ?? false;
                            return (
                                <button
                                    key={`${day.key}-${String(hour)}`}
                                    type="button"
                                    aria-label={`${day.label} ${hourLabel(hour)}`}
                                    aria-pressed={active}
                                    onClick={() => {
                                        onToggle(day.key, hour);
                                    }}
                                    className={`h-10 rounded-md border transition ${
                                        active
                                            ? 'border-portal-accent bg-portal-accent/80 shadow-sm'
                                            : 'border-border bg-muted hover:border-border'
                                    }`}
                                />
                            );
                        })}
                    </Fragment>
                ))}
            </div>
        </div>
    );
}

export default function Screen7Availability({ progress, onNext }: ScreenProps): ReactElement {
    const [matrix, setMatrix] = useState(() => startingWeek(progress.availability_matrix));

    const toggleCell = (day: string, hour: number) => {
        setMatrix((prev) => ({ ...prev, [day]: { ...prev[day], [hour]: !(prev[day]?.[hour] ?? false) } }));
    };
    const summaryText = useMemo(() => weekSummary(matrix, progress.skill_pricing), [matrix, progress.skill_pricing]);

    const handleSubmit = () => {
        void onNext({ current_screen: 8, availability_matrix: matrix });
    };

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-6xl space-y-3">
                <div className="flex items-start space-x-4">
                    <div className="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-portal-accent">
                        <Star className="h-6 w-6 text-portal-accent-fg" />
                    </div>
                    <div className="flex-1 rounded-xl rounded-tl-none border border-border bg-card p-6 shadow-sm">
                        <p className="text-lg font-semibold text-foreground">
                            Tap the hours you’re available to work. Everything else stays yours. I’ll route jobs into
                            the space you open.
                        </p>
                        <div className="mt-3 flex items-center space-x-2 text-sm text-muted-foreground">
                            <Clock className="h-4 w-4" />
                            <span>You can refine specific days later inside your calendar.</span>
                        </div>
                    </div>
                </div>

                <div className="flex flex-wrap gap-3">
                    {presets.map((preset) => (
                        <button
                            key={preset.id}
                            type="button"
                            onClick={() => {
                                setMatrix(preset.week());
                            }}
                            className="rounded-full border border-border bg-muted px-4 py-2 text-sm text-foreground transition hover:bg-accent"
                        >
                            {preset.label}
                        </button>
                    ))}
                </div>

                <WeekGrid matrix={matrix} onToggle={toggleCell} />

                <div className="flex items-center justify-between rounded-xl border border-border bg-muted p-6">
                    <div className="text-left">
                        <p className="text-sm text-muted-foreground">{summaryText}</p>
                    </div>
                    <div className="flex items-center space-x-2 text-sm text-muted-foreground">
                        <Star className="h-4 w-4 text-foreground" />
                        <span>Block time for life anytime - Homie works around you.</span>
                    </div>
                </div>

                <button
                    type="button"
                    onClick={handleSubmit}
                    className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                >
                    <span>Continue</span>
                    <ArrowRight className="h-5 w-5" />
                </button>
            </div>
        </div>
    );
}
