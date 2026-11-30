import type { ComponentProps, ReactElement, Ref } from 'react';
import type { LucideIcon } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** A labelled input, with an icon inside it when given one. */
export function TextField({
    id,
    label,
    icon: Icon,
    inputRef,
    onValue,
    ...input
}: Omit<ComponentProps<typeof Input>, 'onChange' | 'ref'> & {
    id: string;
    label: string;
    icon?: LucideIcon;
    inputRef?: Ref<HTMLInputElement>;
    onValue: (value: string) => void;
}): ReactElement {
    const field = (
        <Input
            id={id}
            ref={inputRef}
            {...input}
            className={Icon ? 'pl-9' : input.className}
            onChange={(e) => {
                onValue(e.target.value);
            }}
        />
    );
    return (
        <div className="space-y-1.5">
            <Label htmlFor={id}>{label}</Label>
            {Icon ? (
                <div className="relative">
                    <Icon className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    {field}
                </div>
            ) : (
                field
            )}
        </div>
    );
}
