import type { ReactElement, ReactNode } from 'react';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { TIMES, timeLabel } from './settings';

export function Setting({
    id,
    title,
    description,
    checked,
    onChange,
    children,
}: {
    id: string;
    title: string;
    description: string;
    checked: boolean;
    onChange: (value: boolean) => void;
    children?: ReactNode;
}): ReactElement {
    return (
        <div className="px-6 py-4">
            <div className="flex items-start justify-between gap-4">
                <div className="min-w-0">
                    <Label htmlFor={id} className="text-sm font-medium text-foreground">
                        {title}
                    </Label>
                    <p id={`${id}-hint`} className="mt-0.5 text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>
                <Switch
                    id={id}
                    checked={checked}
                    onCheckedChange={onChange}
                    aria-describedby={`${id}-hint`}
                    className="mt-0.5"
                />
            </div>
            {children}
        </div>
    );
}

export function TimeSelect({
    id,
    label,
    value,
    onChange,
}: {
    id: string;
    label: string;
    value: number;
    onChange: (value: number) => void;
}): ReactElement {
    // A time saved off the half hour (the app allows any minute) stays selectable as it is.
    const options = TIMES.some((t) => Number(t.value) === value)
        ? TIMES
        : [...TIMES, { value: String(value), label: timeLabel(value) }].sort(
              (a, b) => Number(a.value) - Number(b.value),
          );
    return (
        <div className="space-y-1.5">
            <Label htmlFor={id}>{label}</Label>
            <Select
                value={String(value)}
                onValueChange={(v) => {
                    onChange(Number(v));
                }}
            >
                <SelectTrigger id={id}>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent className="max-h-72">
                    {options.map((t) => (
                        <SelectItem key={t.value} value={t.value}>
                            {t.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
