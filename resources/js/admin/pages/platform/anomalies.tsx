import * as React from 'react';
import { Head, Link } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { DataTable, type Column } from '@/admin/patterns/data-table';

/**
 * Keys whose traffic looked unlike their own past, from AnomalyDetector: what fired, which keys are
 * paused now, and when an owner resumed one. Owners resume their keys themselves from the dashboard.
 */

type EventName = 'anomaly' | 'new_country' | 'paused' | 'resumed';

interface KeyEvent {
    id: number;
    event: EventName;
    rule: string | null;
    why: string | null;
    details: Record<string, string | number> | null;
    tenant: string | null;
    key: string | null;
    environment: 'live' | 'test' | null;
    at: string | null;
}

interface PausedKey {
    id: string;
    name: string;
    prefix: string;
    environment: 'live' | 'test';
    tenant: string | null;
    paused_at: string | null;
}

interface Props {
    events: KeyEvent[];
    paused: PausedKey[];
}

const EVENT: Record<EventName, { label: string; tone: 'warning' | 'destructive' | 'success' | 'info' }> = {
    anomaly: { label: 'Anomaly', tone: 'warning' },
    new_country: { label: 'New country', tone: 'info' },
    paused: { label: 'Paused', tone: 'destructive' },
    resumed: { label: 'Resumed', tone: 'success' },
};

const when = (iso: string | null) =>
    iso === null
        ? ''
        : new Date(iso).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });

/** One figure from an event's details, as text. */
const figure = (e: KeyEvent, name: string): string => String(e.details?.[name] ?? '?');

const RULE_TEXT: Record<string, (e: KeyEvent) => string> = {
    spend_velocity: (e) =>
        `${figure(e, 'credits')} credits in ${figure(e, 'window_minutes')} minutes; usually up to ${figure(e, 'p95')} an hour`,
    night_burst: (e) => `${figure(e, 'requests')} calls overnight; usually ${figure(e, 'usual')}`,
    error_ratio: (e) => `${figure(e, 'refused')} of ${figure(e, 'requests')} calls refused`,
    new_country: (e) => `First call from ${figure(e, 'country')}; it used to call from ${figure(e, 'previous')}`,
};

/** The figures behind an event, in the words the owner's email uses. */
function what(e: KeyEvent): string {
    if (e.event === 'resumed') return 'The owner resumed the key';
    if (e.event === 'paused') return e.why === null ? 'Paused' : `Paused because ${e.why}`;
    const rule = e.event === 'new_country' ? 'new_country' : (e.rule ?? '');
    return RULE_TEXT[rule]?.(e) ?? e.why ?? 'Unusual activity';
}

export default function PlatformAnomalies({ events, paused }: Props): React.ReactElement {
    const columns: Column<KeyEvent>[] = [
        {
            key: 'key',
            header: 'Key',
            csv: (e) => e.key,
            render: (e) => (
                <div>
                    <div className="font-mono text-sm text-[hsl(var(--v2-fg))]">{e.key ?? 'Deleted key'}</div>
                    <div className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        {e.tenant ?? 'No tenant'}
                        {e.environment ? ` · ${e.environment}` : ''}
                    </div>
                </div>
            ),
        },
        {
            key: 'event',
            header: 'Event',
            csv: (e) => EVENT[e.event].label,
            render: (e) => <Badge tone={EVENT[e.event].tone}>{EVENT[e.event].label}</Badge>,
        },
        {
            key: 'what',
            header: 'What happened',
            csv: (e) => what(e),
            render: (e) => <span className="text-sm text-[hsl(var(--v2-fg))]">{what(e)}</span>,
        },
        {
            key: 'at',
            header: 'When',
            align: 'right',
            csv: (e) => e.at,
            render: (e) => (
                <span className="text-sm whitespace-nowrap text-[hsl(var(--v2-fg-muted))]">{when(e.at)}</span>
            ),
        },
    ];

    return (
        <Shell
            title="Key anomalies"
            subtitle="Keys whose traffic looked unlike their own past week, over the last 30 days."
            actions={
                <Button asChild variant="outline">
                    <Link href="/dashboard/v2/platform">Back to Estimate API</Link>
                </Button>
            }
        >
            <Head title="Key anomalies" />

            <PausedNow paused={paused} />

            <DataTable
                toolbar={<h2 className="text-sm font-semibold text-[hsl(var(--v2-fg))]">Last 30 days</h2>}
                csvFilename="estimate-api-anomalies.csv"
                columns={columns}
                rows={events}
                rowKey={(e) => e.id}
                searchable={false}
                emptyIcon={ShieldAlert}
                emptyTitle="Nothing unusual"
                emptyDescription="When a key spends, calls or fails far more than it usually does, it shows up here."
            />
        </Shell>
    );
}

function PausedNow({ paused }: { paused: PausedKey[] }): React.ReactElement | null {
    if (paused.length === 0) return null;

    return (
        <section
            aria-labelledby="paused-keys"
            className="mb-5 rounded-lg border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface))] p-4"
        >
            <h2 id="paused-keys" className="text-sm font-semibold text-[hsl(var(--v2-fg))]">
                Paused now
            </h2>
            <ul className="mt-3 divide-y divide-[hsl(var(--v2-border))]">
                {paused.map((k) => (
                    <li key={k.id} className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-2">
                        <span className="text-sm text-[hsl(var(--v2-fg))]">
                            <span className="font-mono">{k.prefix}</span> {k.name}
                            <span className="text-[hsl(var(--v2-fg-muted))]">
                                {' '}
                                · {k.tenant ?? 'No tenant'} · {k.environment}
                            </span>
                        </span>
                        <span className="text-xs text-[hsl(var(--v2-fg-muted))]">Since {when(k.paused_at)}</span>
                    </li>
                ))}
            </ul>
        </section>
    );
}
