import type { ReactElement, ReactNode } from 'react';
import { Star } from 'lucide-react';
import { cn } from '@/lib/utils';

interface PageHeroProps {
    eyebrow: string;
    title: ReactNode;
    /** The second line of the title, in the muted color. */
    titleRest: ReactNode;
    lead: ReactNode;
    /** A small line under the lead. */
    note?: ReactNode;
    /** The About page's title is set a size larger than the others. */
    large?: boolean;
}

/** The top of a marketing page: the label, a two-line title and the lead under it. */
export function PageHero({ eyebrow, title, titleRest, lead, note, large = false }: PageHeroProps): ReactElement {
    return (
        <section className="relative pt-32 pb-12 sm:pt-40">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <div>
                    <div className="flex items-center justify-center">
                        <span className="inline-flex items-center gap-2 rounded-full border border-border bg-background px-3 py-1 text-xs font-medium text-muted-foreground">
                            <Star className="h-3.5 w-3.5 text-foreground" aria-hidden="true" />
                            {eyebrow}
                        </span>
                    </div>
                </div>

                <div>
                    <h1
                        className={cn(
                            'mx-auto mt-6 max-w-4xl text-center text-4xl font-semibold tracking-[-0.04em] text-foreground',
                            large
                                ? 'sm:text-6xl md:text-7xl lg:leading-[1.04]'
                                : 'sm:text-5xl md:text-6xl lg:leading-[1.06]',
                        )}
                    >
                        {title}
                        <span className="block text-muted-foreground">{titleRest}</span>
                    </h1>
                </div>

                <div>
                    <p className="mx-auto mt-6 max-w-2xl text-center text-lg leading-7 text-balance text-muted-foreground">
                        {lead}
                    </p>
                </div>

                {note ? (
                    <div>
                        <p className="mt-6 text-center text-xs text-muted-foreground">{note}</p>
                    </div>
                ) : null}
            </div>
        </section>
    );
}
