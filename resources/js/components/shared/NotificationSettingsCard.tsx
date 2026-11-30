import type { FormEvent, ReactElement } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatPhone } from '@/lib/formatters';
import { Setting, TimeSelect } from './notifications/SettingParts';
import { saveSettings, type NotificationSettings } from './notifications/settings';
import { TextsFields } from './notifications/TextsFields';

export type { NotificationSettings } from './notifications/settings';

const shownPhone = (s: NotificationSettings): string => (s.phone ? formatPhone(s.phone) : '');

/** The switches as edited, the last saved copy, and the save. */
function useNotificationForm(initial: NotificationSettings) {
    const [saved, setSaved] = useState(initial);
    const [form, setForm] = useState(initial);
    const [phone, setPhone] = useState(() => shownPhone(initial));
    const [consent, setConsent] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [saving, setSaving] = useState(false);

    const turningTextsOn = form.sms_notifications && !saved.sms_notifications;
    const dirty =
        JSON.stringify({ ...form, phone: null }) !== JSON.stringify({ ...saved, phone: null }) ||
        (turningTextsOn && phone !== shownPhone(saved));

    const set = <K extends keyof NotificationSettings>(key: K, value: NotificationSettings[K]) => {
        setForm((prev) => ({ ...prev, [key]: value }));
        setErrors({});
    };

    const save = async (event: FormEvent): Promise<void> => {
        event.preventDefault();
        setSaving(true);
        setErrors({});
        try {
            const result = await saveSettings(form, phone, consent);
            if (result.ok) {
                setSaved(result.settings);
                setForm(result.settings);
                setPhone(shownPhone(result.settings));
                setConsent(false);
                toast.success('Settings saved');
            } else if (result.errors) {
                setErrors(result.errors);
            } else {
                toast.error('We couldn’t save your settings. Try again.');
            }
        } catch {
            // A network failure said nothing, and the switches looked saved.
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };

    const onConsent = (value: boolean): void => {
        setConsent(value);
        setErrors({});
    };
    return { saved, form, phone, setPhone, consent, onConsent, errors, saving, turningTextsOn, dirty, set, save };
}

type SetField = <K extends keyof NotificationSettings>(key: K, value: NotificationSettings[K]) => void;

function QuietHours({ form, set }: { form: NotificationSettings; set: SetField }): ReactElement {
    return (
        <div className="mt-4 grid max-w-sm grid-cols-2 gap-3">
            <TimeSelect
                id="quiet-start"
                label="From"
                value={form.quiet_start}
                onChange={(v) => {
                    set('quiet_start', v);
                }}
            />
            <TimeSelect
                id="quiet-end"
                label="Until"
                value={form.quiet_end}
                onChange={(v) => {
                    set('quiet_end', v);
                }}
            />
        </div>
    );
}

/**
 * How Hometown reaches this person about their jobs: email, texts and quiet hours. The same settings the app keeps;
 * every email's "Update your preferences" opens this.
 */
export function NotificationSettingsCard({ initial }: { initial: NotificationSettings }): ReactElement {
    const n = useNotificationForm(initial);
    const { form, saved } = n;
    return (
        <Card>
            <form onSubmit={(e) => void n.save(e)}>
                <CardHeader>
                    <CardTitle className="text-base font-semibold">Notifications</CardTitle>
                    <CardDescription>How we reach you about bookings, changes and reminders.</CardDescription>
                </CardHeader>
                <CardContent className="divide-y divide-border p-0">
                    <Setting
                        id="notify-email"
                        title="Email"
                        description="Every booking, change and reminder, with the details."
                        checked={form.email_notifications}
                        onChange={(v) => {
                            n.set('email_notifications', v);
                        }}
                    />
                    <Setting
                        id="notify-sms"
                        title="Text messages"
                        description={
                            saved.sms_notifications && saved.phone
                                ? `Reminders and changes, texted to ${formatPhone(saved.phone)}.`
                                : 'Reminders and changes, by text. Off until you turn them on.'
                        }
                        checked={form.sms_notifications}
                        onChange={(v) => {
                            n.set('sms_notifications', v);
                        }}
                    >
                        {n.turningTextsOn ? (
                            <TextsFields
                                phone={n.phone}
                                onPhone={n.setPhone}
                                consent={n.consent}
                                onConsent={n.onConsent}
                                errors={n.errors}
                            />
                        ) : null}
                    </Setting>
                    <Setting
                        id="notify-quiet"
                        title="Quiet hours"
                        description="Texts and app alerts wait until quiet hours end. Emails, and alerts about a job that is starting or under way, still arrive."
                        checked={form.quiet_hours_enabled}
                        onChange={(v) => {
                            n.set('quiet_hours_enabled', v);
                        }}
                    >
                        {form.quiet_hours_enabled ? <QuietHours form={form} set={n.set} /> : null}
                    </Setting>
                    <div className="flex justify-end px-6 py-4">
                        <Button type="submit" loading={n.saving} disabled={!n.dirty}>
                            Save
                        </Button>
                    </div>
                </CardContent>
            </form>
        </Card>
    );
}
