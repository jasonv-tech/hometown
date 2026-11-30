import type { ReactElement } from 'react';
import { BentoTile, CompanyAvatar, EmptyHint, type CompanyLite } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconChevronRight, IconHeart } from '@/components/icons';

interface Props {
    companies: CompanyLite[];
}

/** FavoriteProsBlock, quick-rebooking tile. Empty state directs to the page where bookmarking is actually possible. */
export function FavoriteProsBlock({ companies }: Props): ReactElement {
    return (
        <BentoTile col={{ base: 12, lg: 6, xl: 6 }}>
            <Header />
            {companies.length === 0 ? (
                <EmptyHint
                    icon={<IconHeart size={20} stroke={1.75} />}
                    text="Save a pro you’ve worked with, and they show up here, one tap from booking again."
                    cta={{ href: '/portal/client/favorites', label: 'Open favorites' }}
                />
            ) : (
                <Grid companies={companies} />
            )}
        </BentoTile>
    );
}

function Header() {
    return (
        <div className="flex items-start justify-between gap-2">
            <div className="flex items-start gap-2.5">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-portal-accent-soft text-foreground">
                    <IconHeart size={16} stroke={1.75} />
                </span>
                <div>
                    <p className="font-display text-base font-semibold tracking-tight text-foreground">
                        Your favorite pros
                    </p>
                    <p className="mt-0.5 text-xs text-muted-foreground">The pros you saved to hire again.</p>
                </div>
            </div>
            <Button asChild size="sm" variant="ghost" className="h-7 shrink-0 gap-1 text-xs">
                <a href="/portal/client/favorites">
                    See all <IconChevronRight size={12} stroke={2} />
                </a>
            </Button>
        </div>
    );
}

function Grid({ companies }: { companies: CompanyLite[] }) {
    return (
        <ul className="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-6">
            {companies.slice(0, 6).map((c) => (
                <li key={c.id}>
                    <a
                        href={`/companies/${String(c.id)}`}
                        className="group flex flex-col items-center gap-1.5 rounded-xl p-2 transition-colors hover:bg-portal-accent-soft/40"
                        title={c.name}
                    >
                        <CompanyAvatar company={c} size="lg" />
                        <span className="line-clamp-1 text-center text-xs font-medium text-foreground/80 group-hover:text-foreground">
                            {c.name}
                        </span>
                    </a>
                </li>
            ))}
        </ul>
    );
}
