import type { ReactElement } from 'react';
import * as React from 'react';
import { cn } from '@/admin/lib/cn';

interface SegmentOption<V extends string> {
    value: V;
    label: React.ReactNode;
    count?: number;
}

interface SegmentedControlProps<V extends string> {
    options: SegmentOption<V>[];
    value: V;
    onChange: (value: V) => void;
    'aria-label': string;
    className?: string;
}

/**
 * One choice out of a few (a filter, a range). A radio group: one tab stop,
 * the arrow keys move the choice, and the chosen one reads clearly in both themes.
 */
export function SegmentedControl<V extends string>({
    options,
    value,
    onChange,
    className,
    ...rest
}: SegmentedControlProps<V>): ReactElement {
    const buttonsRef = React.useRef<(HTMLButtonElement | null)[]>([]);

    const select = (index: number): void => {
        const option = options[index];
        if (!option) return;
        onChange(option.value);
        buttonsRef.current[index]?.focus();
    };
    const move = (from: number, step: number): void => {
        select((from + step + options.length) % options.length);
    };

    return (
        <div
            role="radiogroup"
            aria-label={rest['aria-label']}
            className={cn(
                // 36 px tall on a desktop, border and padding included: the height of the inputs and buttons beside it.
                'inline-flex max-w-full flex-nowrap gap-1 overflow-x-auto rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] p-1 sm:p-[3px]',
                className,
            )}
        >
            {options.map((option, index) => {
                const active = option.value === value;
                return (
                    <button
                        key={option.value}
                        ref={(el) => {
                            buttonsRef.current[index] = el;
                        }}
                        type="button"
                        role="radio"
                        aria-checked={active}
                        tabIndex={active ? 0 : -1}
                        onClick={() => {
                            onChange(option.value);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                                e.preventDefault();
                                move(index, 1);
                            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                                e.preventDefault();
                                move(index, -1);
                            } else if (e.key === 'Home' || e.key === 'End') {
                                e.preventDefault();
                                select(e.key === 'Home' ? 0 : options.length - 1);
                            }
                        }}
                        className={cn(
                            'inline-flex h-9 shrink-0 items-center gap-1.5 rounded-[var(--v2-radius-sm)] border px-3 text-xs whitespace-nowrap transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)] sm:h-7',
                            active
                                ? 'border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-raised))] font-semibold text-[hsl(var(--v2-fg))] shadow-[var(--v2-shadow-xs)]'
                                : 'border-transparent font-medium text-[hsl(var(--v2-fg-muted))] hover:text-[hsl(var(--v2-fg))]',
                        )}
                    >
                        {option.label}
                        {option.count !== undefined ? (
                            <span className="text-[hsl(var(--v2-fg-subtle))] tabular-nums">{option.count}</span>
                        ) : null}
                    </button>
                );
            })}
        </div>
    );
}
