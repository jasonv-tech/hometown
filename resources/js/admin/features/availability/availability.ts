export interface Company {
    id: number;
    name: string;
}

export interface Slot {
    day?: number | null | undefined;
    start: string;
    end: string;
}

export interface AvailabilityRecord {
    id: number;
    /** A plain date, YYYY-MM-DD, for a day that differs from the regular week. */
    date: string | null;
    is_active: boolean;
    work_days: number[] | null;
    vacation_days: string[] | null;
    slots: Slot[] | null;
}

export const DAY_LABEL = ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
export const DAY_NAME = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
export const DAY_VALUES = [1, 2, 3, 4, 5, 6, 7];

export interface FormState {
    company_id: number | '';
    date: string;
    is_active: boolean;
    work_days: number[];
    vacation_days: string[];
    slots: Slot[];
}
