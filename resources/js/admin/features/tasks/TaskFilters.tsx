import type { ReactElement } from 'react';
import * as React from 'react';
import { router } from '@inertiajs/react';
import { Search, SlidersHorizontal } from 'lucide-react';
import { Button } from '@/admin/ui/button';
import { Input } from '@/admin/ui/input';
import { Select } from '@/admin/ui/select';
import { cn } from '@/admin/lib/cn';
import type { AssigneeOption, CompanyOption, Filters } from './types';

/** How many of the filters past the search box are set. */
export const filtersOnOf = (filters: Filters): number =>
    [filters.assignee_id, filters.priority, filters.company_id, filters.date_from, filters.date_to].filter(Boolean)
        .length;

type FilterKey = 'search' | 'assignee_id' | 'priority' | 'company_id' | 'date_from' | 'date_to';
type FilterValues = Record<FilterKey, string>;

interface FilterState {
    values: FilterValues;
    set: (key: FilterKey, value: string) => void;
    apply: (overrides?: Partial<Filters>) => void;
}

/** What is typed and picked, sent to the server as the page's query. */
function useFilterState(filters: Filters): FilterState {
    const [values, setValues] = React.useState<FilterValues>({
        search: filters.search ?? '',
        assignee_id: filters.assignee_id ?? '',
        priority: filters.priority ?? '',
        company_id: filters.company_id ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });
    const set = (key: FilterKey, value: string): void => {
        setValues((v) => ({ ...v, [key]: value }));
    };
    const apply = (overrides: Partial<Filters> = {}): void => {
        const params: Record<string, string | undefined> = {
            search: values.search || undefined,
            assignee_id: values.assignee_id || undefined,
            priority: values.priority || undefined,
            company_id: values.company_id || undefined,
            date_from: values.date_from || undefined,
            date_to: values.date_to || undefined,
            ...overrides,
        };
        router.get('/dashboard/v2/tasks', params, { preserveState: true, preserveScroll: true, replace: true });
    };
    return { values, set, apply };
}

/** One row with the other filters, the word "Due" in place of two labels that sat them lower. */
function DueRange({ state }: { state: FilterState }): ReactElement {
    const { values, set, apply } = state;
    return (
        <div className="flex w-full items-center gap-2 sm:w-auto">
            <span className="shrink-0 text-xs font-medium text-[hsl(var(--v2-fg-muted))]">Due</span>
            <Input
                type="date"
                aria-label="Due from"
                value={values.date_from}
                onChange={(e) => {
                    set('date_from', e.target.value);
                }}
                onBlur={() => {
                    apply({ date_from: values.date_from || undefined });
                }}
                className="min-w-0 flex-1 sm:w-[150px] sm:flex-none"
            />
            <span className="text-[hsl(var(--v2-fg-subtle))]" aria-hidden>
                –
            </span>
            <Input
                type="date"
                aria-label="Due until"
                value={values.date_to}
                onChange={(e) => {
                    set('date_to', e.target.value);
                }}
                onBlur={() => {
                    apply({ date_to: values.date_to || undefined });
                }}
                className="min-w-0 flex-1 sm:w-[150px] sm:flex-none"
            />
        </div>
    );
}

function FilterSelects({
    state,
    open,
    assignees,
    companies,
}: {
    state: FilterState;
    open: boolean;
    assignees: AssigneeOption[];
    companies: CompanyOption[];
}): ReactElement {
    const { values, set, apply } = state;
    return (
        <div
            id="task-filters"
            className={cn('w-full flex-wrap items-center gap-3 sm:flex sm:w-auto', open ? 'flex' : 'hidden')}
        >
            <Select
                className="w-full sm:w-44"
                aria-label="Assigned to"
                value={values.assignee_id}
                onChange={(e) => {
                    set('assignee_id', e.target.value);
                    apply({ assignee_id: e.target.value || undefined });
                }}
            >
                <option value="">Anyone</option>
                {assignees.map((a) => (
                    <option key={a.id} value={a.id}>
                        {a.name}
                    </option>
                ))}
            </Select>
            <Select
                className="w-full sm:w-40"
                aria-label="Priority"
                value={values.priority}
                onChange={(e) => {
                    set('priority', e.target.value);
                    apply({ priority: e.target.value || undefined });
                }}
            >
                <option value="">Any priority</option>
                <option value="low">Low</option>
                <option value="normal">Normal</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </Select>
            <Select
                className="w-full sm:w-48"
                aria-label="Company"
                value={values.company_id}
                onChange={(e) => {
                    set('company_id', e.target.value);
                    apply({ company_id: e.target.value || undefined });
                }}
            >
                <option value="">Every company</option>
                {companies.map((c) => (
                    <option key={c.id} value={c.id}>
                        {c.name}
                    </option>
                ))}
            </Select>
            <DueRange state={state} />
        </div>
    );
}

export function TaskFilters({
    filters,
    assignees,
    companies,
}: {
    filters: Filters;
    assignees: AssigneeOption[];
    companies: CompanyOption[];
}): ReactElement {
    const state = useFilterState(filters);
    // On a phone the filters wait behind one button, so the tasks are on the first screen.
    const [filtersOpen, setFiltersOpen] = React.useState(false);
    const filtersOn = filtersOnOf(state.values);

    return (
        <div className="mt-4 flex flex-wrap items-center gap-3">
            <div className="relative min-w-[200px] flex-1">
                <Search className="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-[hsl(var(--v2-fg-subtle))]" />
                <Input
                    value={state.values.search}
                    onChange={(e) => {
                        state.set('search', e.target.value);
                    }}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter') state.apply();
                    }}
                    placeholder="Search tasks…"
                    className="pl-9"
                />
            </div>
            <Button
                variant="outline"
                className="sm:hidden"
                aria-expanded={filtersOpen}
                aria-controls="task-filters"
                onClick={() => {
                    setFiltersOpen((open) => !open);
                }}
            >
                <SlidersHorizontal className="size-4" />
                Filters{filtersOn > 0 ? ` (${String(filtersOn)})` : ''}
            </Button>
            <FilterSelects state={state} open={filtersOpen} assignees={assignees} companies={companies} />
        </div>
    );
}
