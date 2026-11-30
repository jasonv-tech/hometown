import type { ReactElement } from 'react';
import React from 'react';
import { User, Wrench, CalendarDays, ClipboardCheck, Check } from 'lucide-react';
import { cn } from '@/lib/utils';

/*  Types                                                              */

export interface StepDef {
    key: StepKey;
    label: string;
    icon: React.ElementType;
}

type StepKey = 'customer' | 'service' | 'schedule' | 'review';

export const STEPS: StepDef[] = [
    { key: 'customer', label: 'Customer', icon: User },
    { key: 'service', label: 'Service', icon: Wrench },
    { key: 'schedule', label: 'Schedule', icon: CalendarDays },
    { key: 'review', label: 'Review', icon: ClipboardCheck },
];

export function StepIndicator({ steps, activeIndex }: { steps: StepDef[]; activeIndex: number }): ReactElement {
    return (
        <div className="flex w-full items-start justify-center gap-0 px-2 sm:px-0">
            {steps.map((step, i) => {
                const completed = i < activeIndex;
                const active = i === activeIndex;
                const Icon = step.icon;
                return (
                    <React.Fragment key={step.key}>
                        <div className="flex flex-col items-center gap-1.5">
                            <div
                                className={cn(
                                    'flex h-9 w-9 items-center justify-center rounded-full border-2 transition-all duration-300',
                                    completed && 'border-success bg-success text-white',
                                    active && 'scale-110 border-primary bg-primary text-primary-foreground shadow-lg',
                                    !completed && !active && 'border-border bg-muted text-muted-foreground',
                                )}
                            >
                                {completed ? <Check className="h-4 w-4" /> : <Icon className="h-4 w-4" />}
                            </div>
                            <span
                                className={cn(
                                    'hidden text-[11px] font-medium sm:block',
                                    active ? 'text-foreground' : 'text-muted-foreground',
                                )}
                            >
                                {step.label}
                            </span>
                        </div>
                        {i < steps.length - 1 && (
                            <div
                                className={cn(
                                    // Through the middle of the 36px circles, at every width: the row aligns to the top.
                                    'mx-1 mt-[17px] h-0.5 flex-1 rounded-full transition-colors duration-300 sm:mx-2',
                                    i < activeIndex ? 'bg-success' : 'bg-border',
                                )}
                            />
                        )}
                    </React.Fragment>
                );
            })}
        </div>
    );
}

/*  Step 1: Customer                                                   */
