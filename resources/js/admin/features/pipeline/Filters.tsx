import type { ReactElement } from 'react';
import * as React from 'react';
import { router } from '@inertiajs/react';
import { Search, SlidersHorizontal, X } from 'lucide-react';
import { Button } from '@/admin/ui/button';
import { Input } from '@/admin/ui/input';
import { Select } from '@/admin/ui/select';
import { formatDate } from '@/admin/lib/formatters';
import { cn } from '@/admin/lib/cn';
import { STAGES, type CompanyOption, type Filters, type OwnerOption } from './pipeline';

type FilterKey = keyof Filters;
type Values = Record<FilterKey, string>;

const KEYS: FilterKey[] = ['search', 'company_id', 'owner_id', 'stage', 'date_from', 'date_to'];

function FilterChip({ label, onClear }: { label: string; onClear: () => void }): ReactElement {
    return (
        <span className="inline-flex items-center gap-1 rounded-full border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] px-2 py-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
            {label}
            <button
                type="button"
                onClick={onClear}
                aria-label={`Remove ${label}`}
                className="hover:text-[hsl(var(--v2-fg))]"
            >
                <X className="size-3" />
            </button>
        </span>
    );
}

/** The filters as typed, sent to the server as they change; an empty one is left out of the address. */
function usePipelineFilters(filters: Filters) {
    const [values, setValues] = React.useState<Values>(
        () => Object.fromEntries(KEYS.map((k) => [k, filters[k] ?? ''])) as Values,
    );
    const visit = (next: Values): void => {
        const params = Object.fromEntries(Object.entries(next).filter(([, v]) => v !== ''));
        router.get('/dashboard/v2/pipeline', params, { preserveState: true, preserveScroll: true, replace: true });
    };
    const set = (key: FilterKey, value: string): void => {
        setValues((prev) => ({ ...prev, [key]: value }));
    };
    const apply = (key?: FilterKey, value?: string): void => {
        visit(key ? { ...values, [key]: value ?? '' } : values);
    };
    const change = (key: FilterKey, value: string): void => {
        set(key, value);
        apply(key, value);
    };
    const clearAll = (): void => {
        const empty = Object.fromEntries(KEYS.map((k) => [k, ''])) as Values;
        setValues(empty);
        visit(empty);
    };
    return { values, set, apply, change, clearAll };
}

type FilterState = ReturnType<typeof usePipelineFilters>;

interface Lists {
    companies: CompanyOption[];
    owners: OwnerOption[];
}

const nameIn = (list: { id: number; name: string }[], value: string): string =>
    list.find((item) => String(item.id) === value)?.name ?? value;

/** What each chip says, for the filter it clears. */
const CHIP: Record<FilterKey, (value: string, lists: Lists) => string> = {
    search: (v) => `Search: ${v}`,
    stage: (v) => `Stage: ${STAGES.find((s) => s.key === v)?.label ?? v}`,
    company_id: (v, l) => `Company: ${nameIn(l.companies, v)}`,
    owner_id: (v, l) => `Owner: ${nameIn(l.owners, v)}`,
    date_from: (v) => `Closing from ${formatDate(v, 'MMM d, yyyy')}`,
    date_to: (v) => `Closing by ${formatDate(v, 'MMM d, yyyy')}`,
};

function Chips({
    f,
    companies,
    owners,
}: {
    f: FilterState;
    companies: CompanyOption[];
    owners: OwnerOption[];
}): ReactElement {
    return (
        <div className="mt-3 flex flex-wrap gap-2">
            {KEYS.filter((k) => f.values[k] !== '').map((k) => (
                <FilterChip
                    key={k}
                    label={CHIP[k](f.values[k], { companies, owners })}
                    onClear={() => {
                        f.change(k, '');
                    }}
                />
            ))}
        </div>
    );
}

function DateRange({ f }: { f: FilterState }): ReactElement {
    return (
        // Expected to close between two days, named as Tasks names its dates, and applied when a field is left.
        <div className="flex w-full items-center gap-2 sm:w-auto">
            <span className="shrink-0 text-xs font-medium text-[hsl(var(--v2-fg-muted))]">Closing</span>
            <Input
                aria-label="Expected to close from"
                type="date"
                className="min-w-0 flex-1 sm:w-[150px] sm:flex-none"
                value={f.values.date_from}
                onChange={(e) => {
                    f.set('date_from', e.target.value);
                }}
                onBlur={() => {
                    f.apply();
                }}
            />
            <span className="text-[hsl(var(--v2-fg-subtle))]" aria-hidden>
                –
            </span>
            <Input
                aria-label="Expected to close by"
                type="date"
                className="min-w-0 flex-1 sm:w-[150px] sm:flex-none"
                value={f.values.date_to}
                onChange={(e) => {
                    f.set('date_to', e.target.value);
                }}
                onBlur={() => {
                    f.apply();
                }}
            />
        </div>
    );
}

function Selects({ f, companies, owners }: Lists & { f: FilterState }): ReactElement {
    const pick = (key: FilterKey) => (e: React.ChangeEvent<HTMLSelectElement>) => {
        f.change(key, e.target.value);
    };
    return (
        <>
            <Select className="w-full sm:w-40" aria-label="Stage" value={f.values.stage} onChange={pick('stage')}>
                <option value="">Every stage</option>
                {STAGES.map((s) => (
                    <option key={s.key} value={s.key}>
                        {s.label}
                    </option>
                ))}
            </Select>
            <Select
                className="w-full sm:w-44"
                aria-label="Company"
                value={f.values.company_id}
                onChange={pick('company_id')}
            >
                <option value="">Every company</option>
                {companies.map((c) => (
                    <option key={c.id} value={c.id}>
                        {c.name}
                    </option>
                ))}
            </Select>
            <Select className="w-full sm:w-40" aria-label="Owner" value={f.values.owner_id} onChange={pick('owner_id')}>
                <option value="">Anyone</option>
                {owners.map((o) => (
                    <option key={o.id} value={o.id}>
                        {o.name}
                    </option>
                ))}
            </Select>
        </>
    );
}

/** The same filter bar as Tasks: the controls in one row, each named for a screen reader, and a choice applies at once. */
export function PipelineFilters({ filters, companies, owners }: Lists & { filters: Filters }): ReactElement {
    const f = usePipelineFilters(filters);
    // On a phone the filters beyond search wait behind one button: they took half the first screen.
    const [open, setOpen] = React.useState(false);
    const on = KEYS.filter((k) => k !== 'search' && f.values[k] !== '').length;
    const any = on > 0 || f.values.search !== '';
    return (
        <>
            <div className="mt-4 flex flex-wrap items-center gap-3">
                <div className="relative min-w-[200px] flex-1">
                    <Search className="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-[hsl(var(--v2-fg-subtle))]" />
                    <Input
                        aria-label="Search deals"
                        value={f.values.search}
                        onChange={(e) => {
                            f.set('search', e.target.value);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') f.apply();
                        }}
                        placeholder="Search deals…"
                        className="pl-9"
                    />
                </div>
                <Button
                    variant="outline"
                    className="sm:hidden"
                    aria-expanded={open}
                    aria-controls="pipeline-filters"
                    onClick={() => {
                        setOpen((o) => !o);
                    }}
                >
                    <SlidersHorizontal className="size-4" />
                    Filters{on > 0 ? ` (${String(on)})` : ''}
                </Button>
                <div
                    id="pipeline-filters"
                    className={cn('w-full flex-wrap items-center gap-3 sm:flex sm:w-auto', open ? 'flex' : 'hidden')}
                >
                    <Selects f={f} companies={companies} owners={owners} />
                    <DateRange f={f} />
                    {any ? (
                        <Button variant="ghost" onClick={f.clearAll}>
                            Clear
                        </Button>
                    ) : null}
                </div>
            </div>
            {any ? <Chips f={f} companies={companies} owners={owners} /> : null}
        </>
    );
}
