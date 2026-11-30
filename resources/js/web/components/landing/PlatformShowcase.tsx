import { useState, type ReactElement } from 'react';
import { Section, SectionHeading } from './Section';
import { Monitor, BarChart3, Users, CalendarDays, FileText, Target } from 'lucide-react';

const screens = [
    {
        id: 'dashboard',
        label: 'Dashboard',
        icon: Monitor,
        image: 'contractor-dashboard',
        alt: 'The pro’s home page with Homie’s summary, upcoming jobs and the month’s work',
    },
    {
        id: 'leads',
        label: 'Leads',
        icon: Target,
        image: 'contractor-leads',
        alt: 'The leads board, from the first contact to a booked job',
    },
    {
        id: 'customers',
        label: 'Customers',
        icon: Users,
        image: 'contractor-customers',
        alt: 'The customer list with where each customer stands and the work done for them',
    },
    {
        id: 'projects',
        label: 'Jobs',
        icon: CalendarDays,
        image: 'contractor-projects',
        alt: 'The jobs list, each job with its customer, day, status and price',
    },
    {
        id: 'invoices',
        label: 'Invoices',
        icon: FileText,
        image: 'contractor-invoices',
        alt: 'The invoices sent, and which ones have been paid',
    },
    {
        id: 'reports',
        label: 'Reports',
        icon: BarChart3,
        image: 'contractor-reports-pipeline',
        alt: 'Reports with the work done each day, the jobs by status and the top services',
    },
];

/**
 * One screen as its width shows it: the computer's page, and the
 * phone's own layout on a phone, where the computer's page shrank to a quarter and could not be read.
 */
function Shot({ image, alt, eager, className }: { image: string; alt: string; eager: boolean; className: string }) {
    const name = `/images/screenshots/${image}`;
    // Bumped whenever the screenshots are retaken: browsers keep them for a week.
    const version = '?v=20261011';
    return (
        <picture>
            <source media="(max-width: 639px)" srcSet={`${name}-phone.webp${version}`} width={780} height={976} />
            <img
                src={`${name}.webp${version}`}
                alt={alt}
                width={2880}
                height={1620}
                loading={eager ? 'eager' : 'lazy'}
                decoding="async"
                className={className}
            />
        </picture>
    );
}

export function PlatformShowcase(): ReactElement {
    const [active, setActive] = useState(0);

    return (
        <Section labelledBy="platform-showcase-title" width="wide" className="bg-background">
            <SectionHeading
                id="platform-showcase-title"
                eyebrow="For pros"
                title="Your jobs, customers and money in one place"
                lede="Your schedule, leads, customers, invoices and reports, built for solo pros."
            />

            <div className="mt-10 w-full sm:mt-12">
                {/* Tab bar */}
                <div
                    className="flex flex-wrap justify-center gap-1 sm:gap-1.5"
                    role="tablist"
                    aria-label="Screens of the pro portal"
                >
                    {screens.map((s, i) => {
                        const Icon = s.icon;
                        return (
                            <button
                                key={s.id}
                                role="tab"
                                aria-selected={active === i}
                                onClick={() => {
                                    setActive(i);
                                }}
                                className={`flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition-[background-color,color,box-shadow] duration-300 sm:px-4 sm:py-2 sm:text-sm ${
                                    active === i
                                        ? 'bg-foreground text-background shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_8px_20px_-10px_rgb(9_9_11/0.6)]'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                }`}
                            >
                                <Icon className="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                                {s.label}
                            </button>
                        );
                    })}
                </div>

                {/* Screenshot display */}
                <div className="relative mt-8 overflow-hidden rounded-2xl border border-border/80 bg-card shadow-[var(--surface-highlight),0_50px_120px_-50px_rgb(9_9_11/0.55)] sm:mt-10 sm:rounded-[1.25rem]">
                    {/* Browser chrome */}
                    <div className="flex items-center gap-1.5 border-b border-border bg-muted/50 px-3 py-2 sm:gap-2 sm:px-4 sm:py-2.5">
                        <span className="h-2.5 w-2.5 rounded-full bg-border sm:h-3 sm:w-3" />
                        <span className="h-2.5 w-2.5 rounded-full bg-border sm:h-3 sm:w-3" />
                        <span className="h-2.5 w-2.5 rounded-full bg-border sm:h-3 sm:w-3" />
                        <span
                            className="mx-auto hidden h-6 w-full max-w-xs items-center justify-center rounded-md border border-border/70 bg-background/70 font-mono text-[11px] text-muted-foreground sm:flex"
                            aria-hidden="true"
                        >
                            myhomet.com/portal/contractor
                        </span>
                        <span className="hidden w-[3.75rem] sm:block" aria-hidden="true" />
                    </div>

                    {/* Image area: a phone's shape on a phone, the computer's 16:9 above it. */}
                    <div className="relative aspect-[4/5] w-full overflow-hidden bg-muted/20 sm:aspect-[16/9]">
                        {screens.map((s, i) => (
                            <Shot
                                key={s.id}
                                image={s.image}
                                alt={s.alt}
                                eager={i === 0}
                                className={`absolute inset-0 h-full w-full object-cover object-top ${
                                    active === i ? 'opacity-100' : 'opacity-0'
                                }`}
                            />
                        ))}
                        {/* The page goes on below the frame: its lower edge fades into the card rather than cutting a row.
                  On a computer only the content fades: the dark sidebar turned grey fading into white. */}
                        <div
                            aria-hidden
                            className="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-card to-transparent sm:left-[17%] sm:h-24"
                        />
                    </div>
                </div>
            </div>
        </Section>
    );
}
