import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardContent, CardHeader, CardTitle } from '@/admin/ui/card';
import { Badge, type BadgeProps } from '@/admin/ui/badge';
import { buttonVariants } from '@/admin/ui/button';

type Keeps = 'workforce' | 'pro' | 'free';

interface Fate {
    id: number;
    name: string;
    email: string;
    keeps: Keeps;
    source: string | null;
    until: string | null;
}

interface Props {
    ends_on: string | null;
    counts: Record<Keeps, number>;
    pros: Fate[];
    total: number;
}

const KEEPS: Record<Keeps, { label: string; tone: BadgeProps['tone'] }> = {
    workforce: { label: 'Keeps Workforce', tone: 'success' },
    pro: { label: 'Keeps Pro', tone: 'info' },
    free: { label: 'Free features only', tone: 'warning' },
};

const SOURCES: Record<string, string> = {
    iap: 'App store',
    stripe: 'Card on the web',
    admin: 'Granted by the team',
    promo: 'Promo code',
    referral: 'Referral',
    trial: 'Trial',
};

function Summary({ counts }: { counts: Record<Keeps, number> }) {
    return (
        <div className="grid gap-3 sm:grid-cols-3">
            {(Object.keys(KEEPS) as Keeps[]).map((keeps) => (
                <Card key={keeps}>
                    <CardContent className="p-4">
                        <p className="text-sm text-muted-foreground">{KEEPS[keeps].label}</p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">{counts[keeps].toLocaleString()}</p>
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}

function FateRow({ fate }: { fate: Fate }) {
    const keeps = KEEPS[fate.keeps];

    return (
        <tr className="border-t">
            <td className="py-2 pr-4">
                <p className="font-medium">{fate.name === '' ? fate.email : fate.name}</p>
                <p className="text-xs text-muted-foreground">{fate.email}</p>
            </td>
            <td className="py-2 pr-4">
                <Badge tone={keeps.tone}>{keeps.label}</Badge>
            </td>
            <td className="py-2 pr-4 text-sm">{fate.source === null ? '' : (SOURCES[fate.source] ?? fate.source)}</td>
            <td className="py-2 text-sm tabular-nums">{fate.until ?? (fate.source === null ? '' : 'No end date')}</td>
        </tr>
    );
}

export default function Cutover({ ends_on, counts, pros, total }: Props): ReactElement {
    return (
        <Shell title="When the giveaway ends">
            <Head title="Giveaway cutover · Admin" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <p className="text-sm text-muted-foreground">
                        {ends_on === null
                            ? 'No end date is set for the giveaway.'
                            : `What each pro keeps on ${ends_on}.`}
                    </p>
                    <a
                        href="/dashboard/v2/offer-notices/cutover.csv"
                        className={buttonVariants({ variant: 'outline', size: 'sm' })}
                    >
                        <Download className="size-4" aria-hidden />
                        Download CSV
                    </a>
                </div>
                <Summary counts={counts} />
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {total > pros.length
                                ? `First ${String(pros.length)} of ${total.toLocaleString()} pros`
                                : `${total.toLocaleString()} pros`}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="text-xs text-muted-foreground">
                                <tr>
                                    <th className="pr-4 pb-2 font-medium">Pro</th>
                                    <th className="pr-4 pb-2 font-medium">Keeps</th>
                                    <th className="pr-4 pb-2 font-medium">Through</th>
                                    <th className="pb-2 font-medium">Until</th>
                                </tr>
                            </thead>
                            <tbody>
                                {pros.map((fate) => (
                                    <FateRow key={fate.id} fate={fate} />
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </Shell>
    );
}
