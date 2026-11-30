import { useState, type FormEvent, type ReactElement } from 'react';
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
import { csrfToken } from '@/lib/csrf';
import { readJson } from '@/lib/json';

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    initialGoal?: number | null | undefined;
    onSaved?: ((goal: number | null) => void) | undefined;
}

async function saveGoal(goal: number): Promise<number | null> {
    const response = await fetch('/portal/contractor/api/earnings-goal', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: JSON.stringify({ goal }),
    });
    if (!response.ok) throw new Error(String(response.status));
    return (await readJson<{ goal: number | null }>(response)).goal;
}

/** The form, fresh with the saved goal each time the dialog opens. */
function GoalForm({ initialGoal, onOpenChange, onSaved }: Omit<Props, 'open'>): ReactElement {
    const [goal, setGoal] = useState(initialGoal ? String(initialGoal) : '');
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const submit = async (event: FormEvent): Promise<void> => {
        event.preventDefault();
        const parsed = Math.round(Number(goal));
        if (!Number.isFinite(parsed) || parsed < 0) {
            setError('Enter a whole dollar amount.');
            return;
        }
        setSubmitting(true);
        setError(null);
        try {
            onSaved?.(await saveGoal(parsed));
            onOpenChange(false);
        } catch {
            setError("We couldn't save your goal. Try again.");
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <form onSubmit={(a) => void submit(a)}>
            <DialogHeader>
                <DialogTitle>Monthly earnings goal</DialogTitle>
                <DialogDescription>Your dashboard shows how this month is going against it.</DialogDescription>
            </DialogHeader>
            <div className="mt-4 space-y-1.5">
                <Label htmlFor="goal">Goal for each month, in dollars</Label>
                <Input
                    id="goal"
                    type="number"
                    inputMode="numeric"
                    min="0"
                    step="1"
                    value={goal}
                    onChange={(e) => {
                        setGoal(e.target.value);
                    }}
                    placeholder="5000"
                />
                {error ? (
                    <p role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                ) : null}
            </div>
            <DialogFooter className="mt-6">
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => {
                        onOpenChange(false);
                    }}
                    disabled={submitting}
                >
                    Cancel
                </Button>
                <Button type="submit" disabled={goal === '' || submitting}>
                    {submitting ? 'Saving…' : 'Save goal'}
                </Button>
            </DialogFooter>
        </form>
    );
}

/** The pro's monthly target, kept on their account so every device and the dashboard read the same one. */
export function SetEarningsGoalDialog({ open, onOpenChange, initialGoal, onSaved }: Props): ReactElement {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md">
                {open ? <GoalForm initialGoal={initialGoal} onOpenChange={onOpenChange} onSaved={onSaved} /> : null}
            </DialogContent>
        </Dialog>
    );
}
