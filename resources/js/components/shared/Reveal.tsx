import type { ReactElement } from 'react';
import React, { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

interface RevealProps {
    children: React.ReactNode;
    className?: string;
    /** Milliseconds after the block enters the screen, to stagger a row of cards. */
    delay?: number;
    as?: keyof React.JSX.IntrinsicElements;
}

const LESS_MOTION = '(prefers-reduced-motion: reduce)';

/**
 * A landing block that rises into place the first time it scrolls into view. Without IntersectionObserver, or for
 * someone who asked for less motion, it is simply there.
 */
export function Reveal({ children, className, delay = 0, as: Tag = 'div' }: RevealProps): ReactElement {
    const ref = useRef<HTMLElement>(null);
    const [shown, setShown] = useState(false);

    useEffect(() => {
        const element = ref.current;
        if (element === null || !('IntersectionObserver' in window) || window.matchMedia(LESS_MOTION).matches) {
            setShown(true);
            return undefined;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    setShown(true);
                    observer.disconnect();
                }
            },
            { rootMargin: '0px 0px -8% 0px' },
        );
        observer.observe(element);
        return () => {
            observer.disconnect();
        };
    }, []);

    const Element = Tag as React.ElementType;
    return (
        <Element
            ref={ref}
            className={cn('reveal', shown && 'reveal-shown', className)}
            style={delay > 0 ? { transitionDelay: `${String(delay)}ms` } : undefined}
        >
            {children}
        </Element>
    );
}
