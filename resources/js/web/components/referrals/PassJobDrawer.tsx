import type { FormEvent, ReactElement } from 'react';
import { useState } from 'react';
import { Share2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Drawer } from '@/components/ui/Drawer';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { formatTime } from './ReferralGrid';
import { passJob } from './requests';
import type { Appt, Connection, PassForm, Referral } from './types';

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    appointments: Appt[];
    connections: Connection[];
    recipientId: number | null;
    onPassed: (referral: Referral) => void;
}

const blank = (recipientId: number | null): PassForm => ({
    appointment_id: '',
    to_user_id: recipientId === null ? '' : String(recipientId),
    reason: '',
    commission_bps: 500,
    expires_in_hours: 72,
});

interface FieldsProps {
    form: PassForm;
    setForm: (form: PassForm) => void;
}

function JobAndRecipient({
    form,
    setForm,
    appointments,
    connections,
}: FieldsProps & { appointments: Appt[]; connections: Connection[] }): ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="appt">Appointment (optional)</Label>
                <Select
                    value={form.appointment_id}
                    onValueChange={(v) => {
                        setForm({ ...form, appointment_id: v });
                    }}
                >
                    <SelectTrigger id="appt">
                        <SelectValue placeholder="Open referral (no appointment)" />
                    </SelectTrigger>
                    <SelectContent>
                        {appointments.map((a) => (
                            <SelectItem key={a.id} value={String(a.id)}>
                                {a.title} · {formatTime(a.scheduled_at)}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="space-y-1.5">
                <Label htmlFor="recipient">Send to (optional)</Label>
                <Select
                    value={form.to_user_id}
                    onValueChange={(v) => {
                        setForm({ ...form, to_user_id: v });
                    }}
                >
                    <SelectTrigger id="recipient">
                        <SelectValue placeholder="Open to network (anyone can claim)" />
                    </SelectTrigger>
                    <SelectContent>
                        {connections.length === 0 ? (
                            <SelectItem value="__none__" disabled>
                                No connections yet. Add some from the Network page.
                            </SelectItem>
                        ) : (
                            connections.map((c) => (
                                <SelectItem key={c.id} value={String(c.id)}>
                                    {c.name || c.email}
                                </SelectItem>
                            ))
                        )}
                    </SelectContent>
                </Select>
                <p className="text-[11px] text-muted-foreground">
                    Pick a pro you’re connected with to send it straight to them. They get an email and an in-app
                    notification.
                </p>
            </div>
        </>
    );
}

function Terms({ form, setForm }: FieldsProps): ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="reason">Why are you passing it?</Label>
                <Textarea
                    id="reason"
                    rows={3}
                    value={form.reason}
                    onChange={(e) => {
                        setForm({ ...form, reason: e.target.value });
                    }}
                    placeholder="Out of town, double-booked, out of your service area…"
                />
            </div>

            <div className="grid grid-cols-2 gap-3">
                <div className="space-y-1.5">
                    <Label htmlFor="commission">Commission (%)</Label>
                    <Input
                        id="commission"
                        type="number"
                        min={0}
                        max={50}
                        step={1}
                        value={Math.round(form.commission_bps / 100)}
                        onChange={(e) => {
                            setForm({
                                ...form,
                                commission_bps: Math.max(0, Math.min(5000, Number(e.target.value) * 100)),
                            });
                        }}
                    />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="expires">Expires in (hours)</Label>
                    <Input
                        id="expires"
                        type="number"
                        min={1}
                        max={336}
                        value={form.expires_in_hours}
                        onChange={(e) => {
                            setForm({ ...form, expires_in_hours: Number(e.target.value) });
                        }}
                    />
                </div>
            </div>
        </>
    );
}

/** The form, fresh each time the drawer opens. */
function PassJobForm({
    appointments,
    connections,
    recipientId,
    onPassed,
    onClose,
}: Omit<Props, 'open' | 'onOpenChange'> & { onClose: () => void }): ReactElement {
    const [form, setForm] = useState<PassForm>(() => blank(recipientId));
    const [saving, setSaving] = useState(false);
    const submit = async (e: FormEvent): Promise<void> => {
        e.preventDefault();
        setSaving(true);
        try {
            const referral = await passJob(form);
            if (referral) onPassed(referral);
        } finally {
            setSaving(false);
        }
    };
    return (
        <form onSubmit={(e) => void submit(e)} className="space-y-4 p-6">
            <JobAndRecipient form={form} setForm={setForm} appointments={appointments} connections={connections} />
            <Terms form={form} setForm={setForm} />

            <div className="flex justify-end gap-2">
                <Button type="button" variant="outline" onClick={onClose}>
                    Cancel
                </Button>
                <Button type="submit" loading={saving}>
                    <Share2 className="h-4 w-4" />
                    Pass to network
                </Button>
            </div>
        </form>
    );
}

export function PassJobDrawer(props: Props): ReactElement {
    const close = (): void => {
        props.onOpenChange(false);
    };
    return (
        <Drawer
            open={props.open}
            onOpenChange={props.onOpenChange}
            title="Pass a job"
            description="Send this to the network."
        >
            {props.open ? (
                <PassJobForm
                    appointments={props.appointments}
                    connections={props.connections}
                    recipientId={props.recipientId}
                    onPassed={props.onPassed}
                    onClose={close}
                />
            ) : null}
        </Drawer>
    );
}
