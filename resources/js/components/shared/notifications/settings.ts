import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';

export interface NotificationSettings {
    email_notifications: boolean;
    sms_notifications: boolean;
    phone: string | null;
    quiet_hours_enabled: boolean;
    /** Minutes from midnight, where the person is. */
    quiet_start: number;
    quiet_end: number;
}

/** The consent the app shows, word for word: the carrier registration is for this text. */
export const SMS_CONSENT =
    'By providing my phone number, I agree to receive SMS account, appointment and customer-messaging notifications from Hometown Workforce. Message frequency may vary. Standard Message and Data Rates may apply. Reply STOP to opt out. Reply HELP for help. We will not share mobile information with third parties for promotional or marketing purposes.';

/** Minutes from midnight as "9:00 PM". */
export function timeLabel(minutes: number): string {
    const hour = Math.floor(minutes / 60);
    return `${String(hour % 12 || 12)}:${String(minutes % 60).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`;
}

/** Every half hour of the day. */
export const TIMES = [...Array(48).keys()].map((i) => ({ value: String(i * 30), label: timeLabel(i * 30) }));

export type SaveResult =
    { ok: true; settings: NotificationSettings } | { ok: false; errors: Record<string, string> | null };

/** Saves the settings; the saved ones back, the form's complaints, or neither when it failed otherwise. */
export async function saveSettings(form: NotificationSettings, phone: string, consent: boolean): Promise<SaveResult> {
    const res = await fetch('/portal/account/notifications', {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: JSON.stringify({ ...form, phone: form.sms_notifications ? phone : null, sms_consent: consent }),
    });
    const data = await readJsonOrNull<{ errors?: Record<string, string[]>; settings?: NotificationSettings }>(res);
    if (res.status === 422 && data?.errors) {
        const errors = Object.fromEntries(Object.entries(data.errors).map(([k, v]) => [k, v[0] ?? '']));
        return { ok: false, errors };
    }
    return res.ok && data?.settings ? { ok: true, settings: data.settings } : { ok: false, errors: null };
}
