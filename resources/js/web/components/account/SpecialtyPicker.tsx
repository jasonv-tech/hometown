import { useMemo, useState, type ReactElement, type RefObject } from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { Specialty } from '@/web/components/account/types';

/** The services that match the search, grouped by trade, both sorted by name. */
function groupsOf(specialties: Specialty[], query: string): [string, Specialty[]][] {
    const q = query.trim().toLowerCase();
    const bucket = new Map<string, Specialty[]>();
    for (const s of specialties) {
        if (q && !s.name.toLowerCase().includes(q) && !(s.specialty ?? '').toLowerCase().includes(q)) continue;
        const key = s.specialty ?? 'Other';
        bucket.set(key, [...(bucket.get(key) ?? []), s]);
    }
    return [...bucket.entries()]
        .map(([name, items]): [string, Specialty[]] => [name, items.sort((a, b) => a.name.localeCompare(b.name))])
        .sort(([a], [b]) => a.localeCompare(b));
}

function Group({
    name,
    items,
    selected,
    onToggle,
}: {
    name: string;
    items: Specialty[];
    selected: Set<number>;
    onToggle: (id: number) => void;
}): ReactElement {
    const groupSelected = items.filter((i) => selected.has(i.id)).length;
    return (
        <section>
            <div className="mb-2 flex items-center justify-between">
                <h4 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">{name}</h4>
                {groupSelected > 0 && (
                    <span className="text-[11px] font-medium text-foreground">{groupSelected} selected</span>
                )}
            </div>
            <div className="flex flex-wrap gap-1.5">
                {items.map((s) => {
                    const active = selected.has(s.id);
                    return (
                        <button
                            type="button"
                            key={s.id}
                            onClick={() => {
                                onToggle(s.id);
                            }}
                            aria-pressed={active}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-all',
                                active
                                    ? 'border-primary bg-primary text-primary-foreground shadow-sm'
                                    : 'border-border bg-card text-foreground hover:border-foreground/25 hover:bg-muted',
                            )}
                        >
                            {active && <span className="text-sm leading-none">✓</span>}
                            {s.name}
                        </button>
                    );
                })}
            </div>
        </section>
    );
}

function Header({ count, onClear }: { count: number; onClear: () => void }): ReactElement {
    return (
        <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <CardTitle className="text-base font-semibold">Specialties</CardTitle>
                <CardDescription>
                    Pick everything you can do. We use these to match you with the right jobs.
                </CardDescription>
            </div>
            <div className="flex items-center gap-2 text-xs text-muted-foreground">
                <span>
                    <span className="font-semibold text-foreground">{count}</span> selected
                </span>
                {count > 0 && (
                    <button
                        type="button"
                        onClick={onClear}
                        className="rounded border border-border bg-background px-2 py-1 text-[11px] font-medium transition-colors hover:bg-muted"
                    >
                        Clear
                    </button>
                )}
            </div>
        </CardHeader>
    );
}

export function SpecialtyPicker({
    specialties,
    selected,
    onToggle,
    onClear,
    searchRef,
}: {
    specialties: Specialty[];
    selected: number[];
    onToggle: (id: number) => void;
    onClear: () => void;
    searchRef?: RefObject<HTMLInputElement>;
}): ReactElement {
    const [query, setQuery] = useState('');
    const groups = useMemo(() => groupsOf(specialties, query), [specialties, query]);
    const selectedIdSet = useMemo(() => new Set(selected), [selected]);

    return (
        <Card>
            <Header count={selected.length} onClear={onClear} />
            <CardContent className="space-y-4">
                <input
                    ref={searchRef}
                    type="search"
                    aria-label="Search specialties"
                    value={query}
                    onChange={(e) => {
                        setQuery(e.target.value);
                    }}
                    placeholder="Search specialties…"
                    className="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                />
                <div className="max-h-[420px] overflow-y-auto pr-1">
                    {groups.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">
                            No specialties match "{query}".
                        </p>
                    ) : (
                        <div className="space-y-4">
                            {groups.map(([groupName, items]) => (
                                <Group
                                    key={groupName}
                                    name={groupName}
                                    items={items}
                                    selected={selectedIdSet}
                                    onToggle={onToggle}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
