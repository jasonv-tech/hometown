import type { ReactElement } from 'react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Calendar, Clock, Package as PackageIcon } from 'lucide-react';
import { formatDateTZ, formatPriceRange } from '@/admin/lib/formatters';
import type { CallDraftRecord, CallPackage } from './types';

function PickedPackage({ selected_package }: { selected_package: CallPackage }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] p-3">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <p className="text-xs font-semibold tracking-wide text-[hsl(var(--v2-fg))] uppercase">
                        Selected package
                    </p>
                    <p className="mt-0.5 font-medium text-[hsl(var(--v2-fg))]">{selected_package.title || '—'}</p>
                    {selected_package.description ? (
                        <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">{selected_package.description}</p>
                    ) : null}
                </div>
                <div className="shrink-0 text-right">
                    <p className="font-semibold text-[hsl(var(--v2-fg))]">
                        {formatPriceRange(selected_package.price_min, selected_package.price_max)}
                    </p>
                    {selected_package.time_estimate_hours ? (
                        <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                            ~{selected_package.time_estimate_hours}h labor
                        </p>
                    ) : null}
                </div>
            </div>
        </div>
    );
}

export function ServiceCard({
    draft,
    selected_package,
}: {
    draft: CallDraftRecord;
    selected_package: CallPackage | null;
}): ReactElement {
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <PackageIcon className="size-4 text-[hsl(var(--v2-fg))]" />
                    Service + quote
                </CardTitle>
                <CardDescription>What was captured during the call.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <div className="grid grid-cols-2 gap-3">
                    <div>
                        <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Service type</p>
                        <p className="font-medium text-[hsl(var(--v2-fg))]">{draft.service_type || '—'}</p>
                    </div>
                    <div>
                        <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">ZIP code</p>
                        <p className="font-medium text-[hsl(var(--v2-fg))]">{draft.zipcode || '—'}</p>
                    </div>
                </div>
                <div>
                    <p className="mb-1 text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                        Customer description
                    </p>
                    <p className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-3 whitespace-pre-line text-[hsl(var(--v2-fg))]">
                        {draft.description || '—'}
                    </p>
                </div>

                {selected_package ? <PickedPackage selected_package={selected_package} /> : null}
            </CardContent>
        </Card>
    );
}

export function SlotCard({ draft }: { draft: CallDraftRecord }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Clock className="size-4 text-[hsl(var(--v2-fg))]" />
                    Selected slot
                </CardTitle>
                <CardDescription>Time held during the call.</CardDescription>
            </CardHeader>
            <CardContent className="text-sm">
                {draft.selected_slot_start ? (
                    <div className="space-y-1">
                        <p className="flex items-center gap-2 text-[hsl(var(--v2-fg))]">
                            <Calendar className="size-3.5 text-[hsl(var(--v2-fg))]" />
                            {formatDateTZ(draft.selected_slot_start)}
                        </p>
                        {draft.selected_slot_end ? (
                            <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                Ends {formatDateTZ(draft.selected_slot_end)}
                            </p>
                        ) : null}
                    </div>
                ) : (
                    <p className="text-[hsl(var(--v2-fg-muted))]">No slot selected.</p>
                )}
            </CardContent>
        </Card>
    );
}
