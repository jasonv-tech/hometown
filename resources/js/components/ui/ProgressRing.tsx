import type { ReactElement } from 'react';
import * as React from 'react';
import { cn } from '@/lib/utils';

interface ProgressRingProps {
    value: number;
    max?: number;
    size?: number;
    strokeWidth?: number;
    className?: string;
    children?: React.ReactNode;
    trackClassName?: string;
    indicatorClassName?: string;
    label?: string;
}

export function ProgressRing({
    value,
    max = 100,
    size = 96,
    strokeWidth = 8,
    className,
    children,
    trackClassName = 'text-muted',
    indicatorClassName = 'text-foreground',
    label,
}: ProgressRingProps): ReactElement {
    const clamped = Math.min(Math.max(value, 0), max);
    const radius = (size - strokeWidth) / 2;
    const circumference = radius * 2 * Math.PI;
    const offset = circumference - (clamped / max) * circumference;

    return (
        <div
            className={cn('relative inline-flex items-center justify-center', className)}
            role="progressbar"
            aria-valuenow={clamped}
            aria-valuemin={0}
            aria-valuemax={max}
            aria-label={label ?? `Progress ${String(Math.round((clamped / max) * 100))}%`}
        >
            <svg width={size} height={size} className="-rotate-90">
                <circle
                    cx={size / 2}
                    cy={size / 2}
                    r={radius}
                    strokeWidth={strokeWidth}
                    stroke="currentColor"
                    fill="transparent"
                    className={trackClassName}
                />
                <circle
                    cx={size / 2}
                    cy={size / 2}
                    r={radius}
                    strokeWidth={strokeWidth}
                    stroke="currentColor"
                    fill="transparent"
                    strokeDasharray={circumference}
                    strokeDashoffset={offset}
                    strokeLinecap="round"
                    className={cn('transition-[stroke-dashoffset] duration-500', indicatorClassName)}
                />
            </svg>
            {children !== undefined && (
                <div className="absolute inset-0 flex items-center justify-center">{children}</div>
            )}
        </div>
    );
}
