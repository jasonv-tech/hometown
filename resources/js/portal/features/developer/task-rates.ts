/** A task Hometown prices, and an account's own numbers for it. */
export interface Task {
    slug: string;
    trade: string;
    action: string;
    unit: string;
    setup_hours: number;
    hours_per_unit: number;
    min_hours: number;
    typical_hourly: number | null;
}

export interface TaskRate {
    environment: 'live' | 'test';
    task: Task | null;
    hourly_rate: number | null;
    setup_hours: number | null;
    hours_per_unit: number | null;
    min_hours: number | null;
}

export const RATE_FIELDS = ['hourly_rate', 'setup_hours', 'hours_per_unit', 'min_hours'] as const;
export type RateField = (typeof RATE_FIELDS)[number];
export type RateForm = Record<RateField, string>;

export const emptyForm: RateForm = { hourly_rate: '', setup_hours: '', hours_per_unit: '', min_hours: '' };

/** The form as the API takes it: a blank field keeps Hometown's value. */
export function payload(form: RateForm): Record<RateField, number | null> {
    const value = (text: string): number | null => (text.trim() === '' ? null : Number(text));
    return {
        hourly_rate: value(form.hourly_rate),
        setup_hours: value(form.setup_hours),
        hours_per_unit: value(form.hours_per_unit),
        min_hours: value(form.min_hours),
    };
}
