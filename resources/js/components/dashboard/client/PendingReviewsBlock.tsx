import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { BentoTile, CompanyAvatar, EmptyHint, type CompanyLite } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconStar } from '@/components/icons';
import { listItem, listStagger } from '@/lib/motion';

interface PendingReview {
    id: number | string;
    /** What was booked (CustomerAppointmentCard); the listing is the fallback for older rows. */
    title?: string | null;
    company?: CompanyLite | null;
    listing?: { id?: number; title?: string } | null;
}

interface Props {
    items: PendingReview[];
}

/**
 * PendingReviewsBlock, surfaces completed jobs awaiting a star rating. Empty state confirms "you're all caught up" so
 * users feel done, not nagged.
 */
export function PendingReviewsBlock({ items }: Props): ReactElement {
    return (
        <BentoTile col={{ base: 12, lg: 6, xl: 6 }}>
            <Header count={items.length} />
            {items.length === 0 ? (
                <EmptyHint icon={<IconStar size={20} stroke={1.75} />} text="You're all caught up." />
            ) : (
                <ReviewList items={items} />
            )}
        </BentoTile>
    );
}

function Header({ count }: { count: number }) {
    return (
        <div className="flex items-start justify-between gap-2">
            <div className="flex items-start gap-2.5">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted text-foreground">
                    <IconStar size={16} stroke={1.75} />
                </span>
                <div>
                    <p className="font-display text-base font-semibold tracking-tight text-foreground">Reviews</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">Review the work your pros finished.</p>
                </div>
            </div>
            {count > 0 && (
                <span className="badge-soft shrink-0" data-tone="warning">
                    {count}
                </span>
            )}
        </div>
    );
}

function ReviewList({ items }: { items: PendingReview[] }) {
    return (
        <motion.ul variants={listStagger} initial="hidden" animate="visible" className="mt-2 divide-y divide-border/60">
            {items.slice(0, 4).map((a) => (
                <ReviewRow key={a.id} item={a} />
            ))}
        </motion.ul>
    );
}

function ReviewRow({ item }: { item: PendingReview }) {
    return (
        <motion.li variants={listItem}>
            <a
                href={`/portal/client/appointments/${String(item.id)}`}
                className="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg px-2 py-2 transition-colors hover:bg-muted/40 sm:flex-nowrap"
            >
                <CompanyAvatar company={item.company} size="sm" />
                {/* On a phone the button goes under the row, so the pro and the job read whole. */}
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-medium text-foreground">{item.company?.name ?? 'Your pro'}</p>
                    <p className="truncate text-xs text-muted-foreground">
                        {item.title ?? item.listing?.title ?? 'Service completed'}
                    </p>
                </div>
                {/* The same action, named and styled as on Reviews and the appointment's page. */}
                <Button asChild size="sm" className="ml-11 shrink-0 sm:ml-0">
                    <span>Leave a review</span>
                </Button>
            </a>
        </motion.li>
    );
}
