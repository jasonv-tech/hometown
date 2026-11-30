import type { ReactElement } from 'react';
import React from 'react';
import { Button } from '@/components/ui/button';
import { IconArrowRight } from '@/components/icons';

interface Props {
    icon: React.ReactNode;
    text: string;
    cta?: { href: string; label: string };
}

/**
 * EmptyHint, the canonical "tile is empty" state for the bento dashboard. Sits inside a BentoTile when there is no data
 * to show: a quiet icon, one line on what will appear, and an optional way to start. No frame of its own. More in
 * docs/internal/audit/EmptyHint.tsx.md.
 */
export function EmptyHint({ icon, text, cta }: Props): ReactElement {
    return (
        // Fills what is left of its tile, so two empty tiles in a row end on the same line.
        <div className="mt-3 flex flex-1 flex-col items-center justify-center gap-1.5 py-6 text-center">
            <span className="text-muted-foreground/60">{icon}</span>
            <p className="max-w-xs text-[13px] leading-5 text-muted-foreground">{text}</p>
            {cta && (
                <Button size="sm" variant="ghost" asChild className="h-9 text-xs">
                    <a href={cta.href}>
                        {cta.label}
                        <IconArrowRight size={12} stroke={2} className="ml-0.5" />
                    </a>
                </Button>
            )}
        </div>
    );
}
