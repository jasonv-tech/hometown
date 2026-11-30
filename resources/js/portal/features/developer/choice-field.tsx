import React from 'react';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

/** A labelled pick from a short list, in the portal's own select: the same field in signup, playground and billing. */
export function ChoiceField({
    id,
    label,
    value,
    options,
    error,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    options: readonly { value: string; label: string }[];
    error?: string | undefined;
    onChange: (value: string) => void;
}): React.ReactElement {
    return (
        <div className="space-y-1.5">
            <Label htmlFor={id}>{label}</Label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id} className="w-full" aria-invalid={error !== undefined}>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map((o) => (
                        <SelectItem key={o.value} value={o.value}>
                            {o.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {error === undefined ? null : <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}
