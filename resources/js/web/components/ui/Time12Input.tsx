import type { ReactElement } from 'react';
import { cn } from '@/lib/utils';

interface Props {
    value: string; // 24h "HH:mm"
    onChange: (value24: string) => void;
    /** What the time is for, such as "Start"; each part is read as "Start hour", "Start minutes". */
    label: string;
    className?: string;
    disabled?: boolean;
}

type Half = 'AM' | 'PM';

/** "14:05" as the 12-hour parts the picker shows. */
function partsOf(value: string): { hh: string; mm: string; half: Half } {
    const [h24 = '0', m = '00'] = (value || '00:00').split(':').map((s) => s.trim());
    const h = parseInt(h24, 10) || 0;
    const h12 = h % 12 === 0 ? 12 : h % 12;
    return { hh: String(h12).padStart(2, '0'), mm: m.padStart(2, '0'), half: h >= 12 ? 'PM' : 'AM' };
}

const clamp = (raw: string, min: number, max: number, fallback: number): number => {
    const n = parseInt(raw, 10);
    return Number.isFinite(n) ? Math.max(min, Math.min(max, n)) : fallback;
};

/** The parts back as 24h "HH:mm". */
function toValue(hh: string, mm: string, half: Half): string {
    const h24 = (clamp(hh, 1, 12, 12) % 12) + (half === 'PM' ? 12 : 0);
    return `${String(h24).padStart(2, '0')}:${String(clamp(mm, 0, 59, 0)).padStart(2, '0')}`;
}

/**
 * 12-hour time input. Stores/emits 24h "HH:mm" strings (compat with backend and existing slot model) but renders the
 * picker in 12h with AM/PM toggle, sidesteps the inconsistent browser native <input type="time"> locale rendering.
 */
export function Time12Input({ value, onChange, label, className, disabled }: Props): ReactElement {
    const { hh, mm, half } = partsOf(value);
    return (
        <div
            className={cn(
                'inline-flex items-center gap-1 rounded-md border border-input bg-background px-2 py-1 text-sm',
                className,
            )}
        >
            <input
                type="number"
                min={1}
                max={12}
                value={hh}
                disabled={disabled}
                aria-label={`${label} hour`}
                onChange={(e) => {
                    onChange(toValue(e.target.value, mm, half));
                }}
                className="w-9 bg-transparent text-right tabular-nums focus:outline-none"
            />
            <span className="text-muted-foreground">:</span>
            <input
                type="number"
                min={0}
                max={59}
                value={mm}
                disabled={disabled}
                aria-label={`${label} minutes`}
                onChange={(e) => {
                    onChange(toValue(hh, e.target.value, half));
                }}
                className="w-9 bg-transparent tabular-nums focus:outline-none"
            />
            <button
                type="button"
                disabled={disabled}
                aria-label={`${label}, ${half === 'AM' ? 'morning' : 'afternoon'}. Switch to ${half === 'AM' ? 'PM' : 'AM'}`}
                className="rounded px-1 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground"
                onClick={() => {
                    onChange(toValue(hh, mm, half === 'AM' ? 'PM' : 'AM'));
                }}
            >
                {half}
            </button>
        </div>
    );
}
