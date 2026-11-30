import type { ReactElement } from 'react';
import { Search } from 'lucide-react';
import { motion } from 'framer-motion';
import { Input } from '@/components/ui/input';
import { fadeIn } from '@/lib/motion';
import { useTabScroller } from '@/lib/tabScroller';
import { cn } from '@/lib/utils';
import { LIFECYCLE_PILLS } from './customersData';

const navigateStage = (stage: string): void => {
    const url = new URL(window.location.href);
    if (stage) url.searchParams.set('lifecycle_stage', stage);
    else url.searchParams.delete('lifecycle_stage');
    url.searchParams.delete('page');
    window.location.href = url.toString();
};

/** Lifecycle stages as tabs: one row that scrolls on a phone, its edge faded like the tabs'. */
export function StageTabs({ activeStage }: { activeStage: string }): ReactElement {
    const [chipsRef, chipsOverflow] = useTabScroller<HTMLDivElement>('[aria-pressed="true"]');
    return (
        <motion.div
            ref={chipsRef}
            data-overflow={chipsOverflow || undefined}
            variants={fadeIn}
            initial="hidden"
            animate="visible"
            className="flex items-center gap-1 overflow-x-auto border-b border-border [scrollbar-width:none] data-[overflow]:[mask-image:linear-gradient(to_right,black_85%,transparent)] sm:overflow-visible sm:[mask-image:none] [&::-webkit-scrollbar]:hidden"
        >
            {LIFECYCLE_PILLS.map((pill) => {
                const isActive = activeStage === pill.value;
                return (
                    <button
                        key={pill.value}
                        type="button"
                        onClick={() => {
                            navigateStage(pill.value);
                        }}
                        aria-pressed={isActive}
                        className={cn(
                            '-mb-px inline-flex shrink-0 items-center border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                            isActive
                                ? 'border-foreground text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {pill.label}
                    </button>
                );
            })}
        </motion.div>
    );
}

/** Search runs on the server, over every customer, by name, email or phone. */
export function CustomerSearch({
    activeStage,
    search,
}: {
    activeStage: string;
    search: string | undefined;
}): ReactElement {
    return (
        <form method="get" action="/portal/contractor/customers" className="relative w-full max-w-sm">
            {activeStage ? <input type="hidden" name="lifecycle_stage" value={activeStage} /> : null}
            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                name="search"
                type="search"
                defaultValue={search ?? ''}
                placeholder="Search by name, email or phone"
                className="pl-9"
                aria-label="Search customers"
            />
        </form>
    );
}
