import type { ReactElement } from 'react';
import { Check, X } from 'lucide-react';
import { Reveal } from '@/components/shared/Reveal';
import { FREE_UNTIL_LABEL } from '@/web/lib/offer';

interface Row {
    feature: string;
    hometown: boolean | string;
    jobber: boolean | string;
    hcp: boolean | string;
    angi: boolean | string;
}

const rows: Row[] = [
    { feature: 'Designed for solo pros', hometown: true, jobber: false, hcp: false, angi: false },
    { feature: 'Jobs booked for you automatically', hometown: true, jobber: false, hcp: false, angi: false },
    { feature: 'Pro-to-pro referrals', hometown: true, jobber: false, hcp: false, angi: false },
    { feature: 'No pay-per-lead fees', hometown: true, jobber: true, hcp: true, angi: false },
    { feature: 'Territory protection (2 pros / trade)', hometown: true, jobber: false, hcp: false, angi: false },
    { feature: 'Customer chat + image intake', hometown: true, jobber: '$$ add-on', hcp: '$$ add-on', angi: false },
    {
        feature: 'Monthly cost (single solo plan)',
        hometown: `$0 until ${FREE_UNTIL_LABEL}`,
        jobber: '~$59–$149',
        hcp: '~$79–$309',
        angi: '$250–$600 +leads',
    },
];

/** The columns, in order. On a phone each feature is a card that lists them one per line. */
const PLATFORMS: { key: 'hometown' | 'jobber' | 'hcp' | 'angi'; label: string }[] = [
    { key: 'hometown', label: 'Hometown' },
    { key: 'jobber', label: 'Jobber' },
    { key: 'hcp', label: 'Housecall Pro' },
    { key: 'angi', label: 'Angi Pro' },
];

function Cell({
    value,
    accent,
    compact,
}: {
    value: boolean | string;
    accent?: boolean;
    compact?: boolean;
}): ReactElement {
    const mark = compact ? 'h-6 w-6' : 'h-7 w-7';
    const icon = compact ? 'h-3.5 w-3.5' : 'h-4 w-4';
    if (value === true) {
        return (
            <span
                className={`inline-flex ${mark} items-center justify-center rounded-full ${accent ? 'bg-foreground text-background' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'}`}
            >
                <Check className={icon} aria-hidden="true" />
                <span className="sr-only">Yes</span>
            </span>
        );
    }
    if (value === false) {
        return (
            <span
                className={`inline-flex ${mark} items-center justify-center rounded-full bg-muted text-muted-foreground`}
            >
                <X className={icon} aria-hidden="true" />
                <span className="sr-only">No</span>
            </span>
        );
    }
    return (
        <span className={`text-xs leading-tight font-semibold ${accent ? 'text-foreground' : 'text-muted-foreground'}`}>
            {value}
        </span>
    );
}

/** On a phone each feature is a card: the table showed the feature column and nothing else there. */
function PhoneCards(): ReactElement {
    return (
        <ul className="mt-8 space-y-3 md:hidden">
            {rows.map((row) => (
                <li key={row.feature} className="rounded-2xl border border-border bg-card px-4 pt-4 pb-1">
                    <p className="text-sm font-semibold text-foreground">{row.feature}</p>
                    {/* One platform per line, its mark beside its own name: in two columns a mark sat nearer the next name. */}
                    <dl className="mt-2 divide-y divide-border/70">
                        {PLATFORMS.map((platform) => (
                            <div key={platform.key} className="flex items-center justify-between gap-3 py-1.5">
                                <dt
                                    className={`text-sm ${platform.key === 'hometown' ? 'font-semibold text-foreground' : 'text-muted-foreground'}`}
                                >
                                    {platform.label}
                                </dt>
                                <dd className="shrink-0 text-right">
                                    <Cell value={row[platform.key]} accent={platform.key === 'hometown'} compact />
                                </dd>
                            </div>
                        ))}
                    </dl>
                </li>
            ))}
        </ul>
    );
}

function WideTable(): ReactElement {
    return (
        <div className="mt-10 hidden overflow-hidden rounded-3xl border border-border bg-card md:block">
            <div className="overflow-x-auto">
                <table className="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr className="border-b border-border bg-card/60">
                            <th
                                scope="col"
                                className="px-5 py-4 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Feature
                            </th>
                            <th scope="col" className="px-3 py-4 text-center">
                                <div className="inline-flex flex-col items-center">
                                    <span className="rounded-full bg-foreground px-2.5 py-0.5 text-[10px] font-semibold tracking-wider text-background uppercase">
                                        Hometown
                                    </span>
                                    <span className="mt-1 text-xs font-semibold text-foreground">Workforce</span>
                                </div>
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-4 text-center text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Jobber
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-4 text-center text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Housecall Pro
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-4 text-center text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Angi Pro
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row, i) => (
                            <tr key={row.feature} className={i % 2 === 1 ? 'bg-muted/30' : ''}>
                                <td className="px-5 py-4 text-sm font-medium text-foreground">{row.feature}</td>
                                <td className="px-3 py-4 text-center">
                                    <Cell value={row.hometown} accent />
                                </td>
                                <td className="px-3 py-4 text-center">
                                    <Cell value={row.jobber} />
                                </td>
                                <td className="px-3 py-4 text-center">
                                    <Cell value={row.hcp} />
                                </td>
                                <td className="px-3 py-4 text-center">
                                    <Cell value={row.angi} />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

export function ComparisonTable(): ReactElement {
    return (
        <section className="py-12 sm:py-16" aria-labelledby="compare-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <h2
                            id="compare-title"
                            className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            How we stack up.
                        </h2>
                        <p className="mt-4 text-base text-muted-foreground">
                            Side-by-side against the platforms most solo pros are already paying for.
                        </p>
                    </div>
                </Reveal>

                {/* A phone showed the feature column and nothing else: the other columns sat off-screen with no hint. */}
                <Reveal delay={120}>
                    <PhoneCards />
                    <WideTable />
                </Reveal>

                <Reveal delay={200}>
                    <p className="mt-6 text-center text-xs text-muted-foreground">
                        Competitor pricing reflects publicly listed single-user plans as of 2026. Trademarks belong to
                        their respective owners.
                    </p>
                </Reveal>
            </div>
        </section>
    );
}
