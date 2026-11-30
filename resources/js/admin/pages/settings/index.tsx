import type { ReactElement } from 'react';
import * as React from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Kbd } from '@/admin/ui/kbd';

interface Props {
    offer: {
        free_until: string | null;
        free_period_ended: boolean;
        workforce_price: string | null;
        pro_price: string;
        end_notices: boolean;
    };
    business: {
        time_zone: string;
        email_from: string;
        overdue_days: number;
    };
}

function Row({ label, children }: { label: string; children: React.ReactNode }): ReactElement {
    return (
        <div className="flex items-start justify-between gap-6 py-2.5 text-sm">
            <dt className="text-[hsl(var(--v2-fg-muted))]">{label}</dt>
            <dd className="text-right font-medium text-[hsl(var(--v2-fg))]">{children}</dd>
        </div>
    );
}

const SHORTCUTS: { keys: string[]; action: string }[] = [
    { keys: ['⌘', 'K'], action: 'Search and commands' },
    { keys: ['N'], action: 'New call' },
    { keys: ['⌘', 'S'], action: 'Save a call as a draft' },
    { keys: ['⌘', '↩'], action: 'Book the call' },
];

export default function SettingsIndex({ offer, business }: Props): ReactElement {
    return (
        <>
            <Head title="Settings" />
            <Shell
                breadcrumbs={[{ label: 'Settings' }]}
                title="Settings"
                subtitle="What the platform runs with. These are set on the server."
                contain="wide"
            >
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Plans and the free period</CardTitle>
                            <CardDescription>
                                What pros see on the plan page and in the emails before the free period ends.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <dl className="divide-y divide-[hsl(var(--v2-border))]">
                                <Row label="Free for every pro until">
                                    {offer.free_until
                                        ? offer.free_period_ended
                                            ? `Ended ${offer.free_until}`
                                            : offer.free_until
                                        : 'Ended'}
                                </Row>
                                <Row label="Workforce plan after the free period">
                                    {offer.workforce_price ?? (
                                        <span className="text-[hsl(var(--v2-warning-fg))]">
                                            Not set. The free-period emails won&rsquo;t go out until it is.
                                        </span>
                                    )}
                                </Row>
                                <Row label="Pro plan">{offer.pro_price}</Row>
                                <Row label="Emails before the end">{offer.end_notices ? 'On' : 'Off'}</Row>
                            </dl>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Business</CardTitle>
                            <CardDescription>How times, emails and old jobs are handled.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <dl className="divide-y divide-[hsl(var(--v2-border))]">
                                <Row label="Time zone">{business.time_zone}</Row>
                                <Row label="Emails come from">{business.email_from}</Row>
                                <Row label="An open job is cancelled automatically after">
                                    {business.overdue_days === 1 ? '1 day' : `${String(business.overdue_days)} days`}
                                </Row>
                            </dl>
                        </CardContent>
                    </Card>
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Keyboard shortcuts</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid grid-cols-1 gap-x-8 sm:grid-cols-2">
                                {SHORTCUTS.map(({ keys, action }) => (
                                    <div key={action} className="flex items-center justify-between gap-4 py-2 text-sm">
                                        <dt className="text-[hsl(var(--v2-fg))]">{action}</dt>
                                        <dd className="flex items-center gap-1">
                                            {keys.map((key) => (
                                                <Kbd key={key}>{key}</Kbd>
                                            ))}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </CardContent>
                    </Card>
                </div>
            </Shell>
        </>
    );
}
