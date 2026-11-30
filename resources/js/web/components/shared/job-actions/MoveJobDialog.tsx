import { useState, type FormEvent, type ReactElement } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { OFFLINE, postJob } from './jobRequests';
import { inputValue, noKeyboardOnTouch, type ActionableJob } from './jobRules';

interface MoveProps<T extends ActionableJob> {
    job: T;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    tells: boolean;
    onMoved: (job: T) => void;
}

const CONFIRMING = {
    label: 'Date and time',
    keep: 'Not now',
    save: 'Confirm the time',
    failed: 'We couldn’t confirm this job. Try again.',
    done: 'Job confirmed',
};
const MOVING = {
    label: 'New date and time',
    keep: 'Keep the time',
    save: 'Move job',
    failed: 'We couldn’t move this job. Try again.',
    done: 'Job moved',
};

/** A request still waiting for the pro is confirmed by the time given here; a booked job is moved. */
function wordsFor(job: ActionableJob, tells: boolean) {
    const name = job.customer?.name || 'The customer';
    if (job.status !== 'pending') {
        return {
            ...MOVING,
            title: 'Move this job',
            description: tells ? `${name} is told the new time.` : 'Pick the new time.',
        };
    }
    return {
        ...CONFIRMING,
        title: job.scheduled_at ? 'Confirm the time' : 'Set a time for this job',
        description: `Saving the time confirms the job.${tells ? ` ${name} is told.` : ''}`,
    };
}

/** The form: it mounts each time the dialog opens, so it starts from the job's current time. */
function MoveForm<T extends ActionableJob>({ props }: { props: MoveProps<T> }): ReactElement {
    const { job } = props;
    const [when, setWhen] = useState(() => (job.scheduled_at ? inputValue(new Date(job.scheduled_at)) : ''));
    const [today] = useState(() => inputValue(new Date()).slice(0, 10));
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const words = wordsFor(job, props.tells);
    const fieldId = `move-${String(job.id)}`;

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        setSaving(true);
        setError(null);
        try {
            const reply = await postJob(job, 'reschedule', { scheduled_at: when });
            if (!reply.appointment) {
                setError(reply.message ?? words.failed);
                return;
            }
            props.onMoved({ ...job, ...reply.appointment });
            props.onOpenChange(false);
            toast.success(words.done);
        } catch {
            setError(OFFLINE);
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={(e) => void submit(e)}>
            <DialogHeader className="text-left">
                <DialogTitle>{words.title}</DialogTitle>
                <DialogDescription>{words.description} Times are Central Time.</DialogDescription>
            </DialogHeader>
            <div className="mt-4 space-y-1.5">
                <Label htmlFor={fieldId}>{words.label}</Label>
                {/* From the start of today: a minimum with minutes made any round time, and the job's own, invalid. The
                    server refuses a time that has passed and says so. */}
                <Input
                    id={fieldId}
                    type="datetime-local"
                    min={`${today}T00:00`}
                    value={when}
                    onChange={(e) => {
                        setWhen(e.target.value);
                    }}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? `${fieldId}-error` : undefined}
                    required
                />
                {error && (
                    <p id={`${fieldId}-error`} role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                )}
            </div>
            <DialogFooter className="mt-6">
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => {
                        props.onOpenChange(false);
                    }}
                    disabled={saving}
                >
                    {words.keep}
                </Button>
                <Button type="submit" loading={saving} disabled={when === ''}>
                    {words.save}
                </Button>
            </DialogFooter>
        </form>
    );
}

export function MoveJobDialog<T extends ActionableJob>(props: MoveProps<T>): ReactElement {
    return (
        <Dialog open={props.open} onOpenChange={props.onOpenChange}>
            <DialogContent className="sm:max-w-md" onOpenAutoFocus={noKeyboardOnTouch}>
                <MoveForm props={props} />
            </DialogContent>
        </Dialog>
    );
}
