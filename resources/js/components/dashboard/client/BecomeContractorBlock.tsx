import type { ReactElement } from 'react';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconArrowUpRight, IconUserPlus } from '@/components/icons';

interface Props {
    canBecome: boolean;
}

/**
 * BecomeContractorBlock, soft upsell to flip on contractor mode for clients who can. Renders nothing for users who
 * can't or already are contractors.
 */
export function BecomeContractorBlock({ canBecome }: Props): ReactElement | null {
    if (!canBecome) return null;
    return (
        <BentoTile col={{ base: 12 }} highlight>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex min-w-0 items-center gap-3">
                    <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-portal-accent-soft text-foreground">
                        <IconUserPlus size={18} stroke={1.75} />
                    </div>
                    <div className="min-w-0">
                        <p className="font-display text-sm font-semibold tracking-tight text-foreground">
                            Do you work in the trades?
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Offer your services on Hometown Workforce. Setting up as a pro is free.
                        </p>
                    </div>
                </div>
                <Button
                    asChild
                    size="sm"
                    className="h-8 gap-1.5 bg-portal-accent text-portal-accent-fg hover:opacity-90"
                >
                    <a href="/portal/become-contractor">
                        Become a pro
                        <IconArrowUpRight size={14} stroke={2} />
                    </a>
                </Button>
            </div>
        </BentoTile>
    );
}
