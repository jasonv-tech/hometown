import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Calendar, FileText, FolderOpen, MapPin, Phone, Play, Search, User as UserIcon } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Input } from '@/admin/ui/input';
import { EmptyState } from '@/admin/patterns/empty-state';
import { StatCard } from '@/admin/patterns/stat-card';
import { Button } from '@/admin/ui/button';
import { formatDateTZ, formatRelative } from '@/admin/lib/formatters';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { statusTone } from '@/admin/features/calls/draftStatus';

interface Draft {
    id: number;
    status: string;
    phone_e164: string | null;
    zipcode: string | null;
    service_type: string | null;
    description: string | null;
    contact_name: string | null;
    contact_email: string | null;
    selected_slot_start: string | null;
    appointment_id: number | null;
    updated_at: string;
    created_at: string;
}

interface Props {
    drafts: {
        data: Draft[];
        meta?: { current_page: number; last_page: number; total: number };
    };
    filters?: { q?: string; status?: string };
}

function statusLabel(status: string): string {
    return status.charAt(0).toUpperCase() + status.slice(1);
}

interface Counts {
    total: number;
    pending: number;
    converted: number;
    discarded: number;
}

function countsOf(items: Draft[]): Counts {
    const counts: Counts = { total: items.length, pending: 0, converted: 0, discarded: 0 };
    for (const d of items) {
        if (d.status === 'pending' || d.status === 'converted' || d.status === 'discarded') counts[d.status] += 1;
    }
    return counts;
}

function DraftStats({ counts }: { counts: Counts }): ReactElement {
    return (
        <div className="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
            <StatCard label="Total" value={counts.total} icon={FileText} tone="primary" hint="All drafts" />
            <StatCard label="Pending" value={counts.pending} icon={Phone} tone="warning" hint="Awaiting action" />
            <StatCard
                label="Converted"
                value={counts.converted}
                icon={Calendar}
                tone="success"
                hint="Booked successfully"
            />
            <StatCard
                label="Discarded"
                value={counts.discarded}
                icon={FolderOpen}
                tone="neutral"
                hint="Not converted"
            />
        </div>
    );
}

function DraftActions({ draft: d }: { draft: Draft }): ReactElement {
    return (
        <div className="flex items-center gap-2 pt-1">
            <Button size="sm" variant="outline" asChild>
                <Link href={`/dashboard/v2/calls/${String(d.id)}`}>Details</Link>
            </Button>
            {d.appointment_id ? (
                <Button size="sm" asChild>
                    <Link href={`/dashboard/v2/appointments/${String(d.appointment_id)}`}>View booking</Link>
                </Button>
            ) : null}
            {!d.appointment_id && d.status === 'pending' ? (
                <Button size="sm" asChild>
                    <Link href={`/dashboard/v2/calls/new?resume=${String(d.id)}`}>
                        <Play className="size-3" /> Resume
                    </Link>
                </Button>
            ) : null}
        </div>
    );
}

function DraftCard({ draft: d }: { draft: Draft }): ReactElement {
    return (
        <Card className="group transition-all hover:border-[hsl(var(--v2-border-strong))] hover:shadow-sm">
            <CardContent className="space-y-3 p-4">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0 flex-1">
                        <Link
                            href={`/dashboard/v2/calls/${String(d.id)}`}
                            className="block truncate text-base font-semibold text-[hsl(var(--v2-fg))] transition-colors group-hover:text-[hsl(var(--v2-fg))] hover:underline"
                        >
                            {d.contact_name || d.phone_e164 || `Draft #${String(d.id)}`}
                        </Link>
                        <p className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                            Updated {formatRelative(d.updated_at)}
                        </p>
                    </div>
                    <Badge tone={statusTone(d.status)}>{statusLabel(d.status)}</Badge>
                </div>
                <div className="divide-y divide-[hsl(var(--v2-border))] rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))]">
                    <InfoRow
                        icon={<UserIcon className="size-3.5 text-[hsl(var(--v2-fg))]" />}
                        label="Service"
                        value={d.service_type || '—'}
                    />
                    <InfoRow
                        icon={<MapPin className="size-3.5 text-[hsl(var(--v2-info-fg))]" />}
                        label="ZIP"
                        value={d.zipcode || '—'}
                    />
                    <InfoRow
                        icon={<Phone className="size-3.5 text-[hsl(var(--v2-success-fg))]" />}
                        label="Phone"
                        value={d.phone_e164 || '—'}
                    />
                    <InfoRow
                        icon={<Calendar className="size-3.5 text-[hsl(var(--v2-warning-fg))]" />}
                        label="Slot"
                        value={d.selected_slot_start ? formatDateTZ(d.selected_slot_start) : 'Not picked'}
                    />
                </div>
                {d.description ? (
                    <p className="line-clamp-2 rounded-[var(--v2-radius-md)] bg-[hsl(var(--v2-surface-1))] px-3 py-2 text-xs leading-relaxed text-[hsl(var(--v2-fg-muted))]">
                        {d.description}
                    </p>
                ) : null}
                <DraftActions draft={d} />
            </CardContent>
        </Card>
    );
}

function Filters({ filters }: { filters: { q?: string; status?: string } }): ReactElement {
    const [q, setQ] = React.useState(filters.q ?? '');
    const [status, setStatus] = React.useState(filters.status ?? '');
    const submit = (next: { q?: string; status?: string }) => {
        router.get(
            '/dashboard/v2/calls/drafts',
            { q: next.q ?? q, status: next.status ?? status },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };
    return (
        <div className="mb-4 flex flex-wrap items-center gap-2">
            <div className="relative min-w-60 flex-1">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-[hsl(var(--v2-fg-muted))]" />
                <Input
                    placeholder="Search name, phone, ZIP, service…"
                    value={q}
                    onChange={(e) => {
                        setQ(e.target.value);
                    }}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter') submit({ q });
                    }}
                    className="pl-8"
                />
            </div>
            {/* The same control as the other queues' status filters. */}
            <SegmentedControl
                aria-label="Status"
                value={status}
                onChange={(s) => {
                    setStatus(s);
                    submit({ status: s });
                }}
                options={[
                    { value: '', label: 'All' },
                    { value: 'pending', label: 'Pending' },
                    { value: 'converted', label: 'Converted' },
                    { value: 'discarded', label: 'Discarded' },
                ]}
            />
        </div>
    );
}

export default function DraftsPage({ drafts, filters = {} }: Props): ReactElement {
    const items = drafts.data;
    const counts = countsOf(items);
    const filtered = Boolean(filters.q) || (Boolean(filters.status) && filters.status !== 'all');

    return (
        <>
            <Head title="Call drafts" />
            <Shell
                breadcrumbs={[{ label: 'Call drafts' }]}
                title="Call drafts"
                actions={
                    <Button asChild>
                        <Link href="/dashboard/v2/calls/new">
                            <Phone className="size-3.5" /> New call
                        </Link>
                    </Button>
                }
            >
                {/* No row of zeros over an empty list. */}
                {counts.total > 0 ? <DraftStats counts={counts} /> : null}
                <Filters filters={filters} />
                {/* Grid */}
                {items.length === 0 ? (
                    <EmptyState
                        icon={FolderOpen}
                        title={filtered ? 'No drafts match your filters' : 'No call drafts yet'}
                        description={
                            filtered
                                ? 'Change the filters above, or start a new call.'
                                : 'A call you start and do not finish is saved here.'
                        }
                        action={
                            <Button asChild>
                                <Link href="/dashboard/v2/calls/new">New call</Link>
                            </Button>
                        }
                    />
                ) : (
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                        {items.map((d) => (
                            <DraftCard key={d.id} draft={d} />
                        ))}
                    </div>
                )}
            </Shell>
        </>
    );
}

function InfoRow({ icon, label, value }: { icon: React.ReactNode; label: string; value: string }) {
    return (
        <div className="flex items-center gap-2.5 px-3 py-2 text-xs">
            {icon}
            <span className="w-14 shrink-0 font-medium text-[hsl(var(--v2-fg-muted))]">{label}</span>
            <span className="truncate text-[hsl(var(--v2-fg))]">{value}</span>
        </div>
    );
}
