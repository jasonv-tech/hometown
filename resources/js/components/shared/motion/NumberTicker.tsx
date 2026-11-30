import type { ReactElement } from 'react';
import { cn } from '@/lib/utils';

interface Props {
    value: number;
    prefix?: string;
    suffix?: string;
    className?: string;
    /** Format the rounded integer (e.g. compact currency). Default: identity. */
    format?: (n: number) => string;
}

/** A figure in tabular numerals, shown as it is: no count-up. */
export function NumberTicker({ value, prefix = '', suffix = '', className, format }: Props): ReactElement {
    const rounded = Math.round(value);

    return (
        <span className={cn('num-tabular', className)}>
            {prefix}
            {format ? format(rounded) : String(rounded)}
            {suffix}
        </span>
    );
}
