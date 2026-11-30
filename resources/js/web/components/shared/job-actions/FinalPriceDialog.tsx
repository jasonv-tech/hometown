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
import { formatJobPrice } from '@/lib/formatters';
import { hasPrice, noKeyboardOnTouch, type ActionableJob } from './jobRules';

export interface FinalPriceProps {
    job: ActionableJob;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    optional?: boolean;
    submitLabel: string;
    cancelLabel: string;
    onSubmit: (price: number | null) => Promise<void>;
}

/** As people write an amount: "$1,200" and "350.00" are 1200 and 350; empty is null; anything else is NaN. */
function amountOf(value: string): number | null {
    const trimmed = value.trim().replace(/^\$/, '').replace(/,/g, '');
    return trimmed === '' ? null : Number(trimmed);
}

function problemWith(amount: number | null, optional: boolean): string | null {
    if (amount !== null && (!Number.isFinite(amount) || amount < 0 || amount > 1_000_000)) {
        return 'Enter the amount in dollars, like 350.';
    }
    return amount === null && !optional ? 'Enter what you charged, in dollars.' : null;
}

function hintOf(job: ActionableJob, optional: boolean): string {
    const estimate = formatJobPrice(job.price, job.price_min, job.price_max);
    return [estimate ? `Estimated at ${estimate}.` : null, optional ? 'Leave it empty if you don’t know it yet.' : null]
        .filter(Boolean)
        .join(' ');
}

/** The form: it mounts each time the dialog opens, so it starts empty. */
function PriceForm({ props }: { props: FinalPriceProps }): ReactElement {
    const { job, optional = false } = props;
    const [value, setValue] = useState('');
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const fieldId = `final-price-${String(job.id)}`;

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        const amount = amountOf(value);
        const problem = problemWith(amount, optional);
        if (problem) {
            setError(problem);
            return;
        }
        setSaving(true);
        try {
            await props.onSubmit(amount);
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={(e) => void submit(e)} noValidate>
            <DialogHeader className="text-left">
                <DialogTitle>{props.title}</DialogTitle>
                <DialogDescription>{props.description}</DialogDescription>
            </DialogHeader>
            <div className="mt-4 space-y-1.5">
                <Label htmlFor={fieldId}>
                    {optional ? 'What you charged, in dollars (optional)' : 'What you charged, in dollars'}
                </Label>
                {/* A text field with the number pad: an amount is typed, never stepped with arrows. */}
                <Input
                    id={fieldId}
                    type="text"
                    inputMode="decimal"
                    autoComplete="off"
                    placeholder={`e.g. ${String(hasPrice(job) ? Math.round(job.price ?? 0) : 350)}`}
                    value={value}
                    onChange={(e) => {
                        setValue(e.target.value);
                    }}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={`${fieldId}-hint`}
                />
                <p
                    id={`${fieldId}-hint`}
                    className={error ? 'text-sm text-destructive' : 'text-sm text-muted-foreground'}
                    role={error ? 'alert' : undefined}
                >
                    {error ?? hintOf(job, optional)}
                </p>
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
                    {props.cancelLabel}
                </Button>
                <Button type="submit" loading={saving}>
                    {props.submitLabel}
                </Button>
            </DialogFooter>
        </form>
    );
}

/**
 * What the pro charged, in dollars. Finishing a job with only an estimate asks for it, and may go without; adding it to
 * a finished job needs it.
 */
export function FinalPriceDialog(props: FinalPriceProps): ReactElement {
    return (
        <Dialog open={props.open} onOpenChange={props.onOpenChange}>
            <DialogContent className="sm:max-w-md" onOpenAutoFocus={noKeyboardOnTouch}>
                <PriceForm props={props} />
            </DialogContent>
        </Dialog>
    );
}
