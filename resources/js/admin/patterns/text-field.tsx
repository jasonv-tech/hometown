import type { InputHTMLAttributes, ReactElement, ReactNode } from 'react';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';

interface TextFieldProps extends Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'id' | 'value' | 'onChange' | 'className'
> {
    id: string;
    label: ReactNode;
    value: string;
    onChange: (value: string) => void;
    /** The wrapper's classes, for its place in the form's grid. */
    className?: string | undefined;
    /** A line under the field that says how it is used. */
    hint?: ReactNode;
    /** The server's word on what is wrong with it. */
    error?: string | undefined;
}

/** A labelled input with its hint and its error under it, as every panel form lays them out. */
export function TextField({
    id,
    label,
    value,
    onChange,
    className,
    hint,
    error,
    ...input
}: TextFieldProps): ReactElement {
    return (
        <div className={className}>
            <Label htmlFor={id}>{label}</Label>
            <Input
                {...input}
                id={id}
                value={value}
                aria-invalid={error ? true : undefined}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
            />
            {hint ? <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">{hint}</p> : null}
            {error ? <p className="mt-1 text-xs text-[hsl(var(--v2-destructive-fg))]">{error}</p> : null}
        </div>
    );
}
