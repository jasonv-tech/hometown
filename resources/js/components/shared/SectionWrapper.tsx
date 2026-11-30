import type { ReactElement } from 'react';
import React from 'react';
import { cn } from '@/lib/utils';

interface SectionWrapperProps {
    children: React.ReactNode;
    className?: string;
    muted?: boolean;
    id?: string;
}

export function SectionWrapper({ children, className, muted = false, id }: SectionWrapperProps): ReactElement {
    return (
        <section id={id} className={cn('px-4 py-5 sm:px-6 lg:px-8 lg:py-24', muted && 'bg-muted', className)}>
            <div className="mx-auto max-w-7xl">{children}</div>
        </section>
    );
}
