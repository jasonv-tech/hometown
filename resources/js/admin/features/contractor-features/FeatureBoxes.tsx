import type { ReactElement } from 'react';
import { Checkbox } from '@/admin/ui/checkbox';
import { Badge } from '@/admin/ui/badge';
import type { FeatureEntry, FeatureGroup } from './types';

interface FeatureBoxesProps {
    groups: FeatureGroup[];
    isOn: (key: string) => boolean;
    inPlan: (key: string) => boolean;
    onToggle: (key: string, on: boolean) => void;
    /** The key being saved, whose box waits for the answer. */
    saving?: string | null;
}

/** One box per panel and feature, grouped; a box that differs from the plan says so beside its name. */
export function FeatureBoxes({ groups, isOn, inPlan, onToggle, saving = null }: FeatureBoxesProps): ReactElement {
    return (
        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
            {groups.map((group) => (
                <fieldset key={group.label} className="min-w-0">
                    <legend className="mb-2 text-xs font-medium tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                        {group.label}
                    </legend>
                    <ul className="space-y-1">
                        {group.items.map((item) => (
                            <FeatureBox
                                key={item.key}
                                item={item}
                                on={isOn(item.key)}
                                fromPlan={inPlan(item.key)}
                                saving={saving === item.key}
                                onToggle={onToggle}
                            />
                        ))}
                    </ul>
                </fieldset>
            ))}
        </div>
    );
}

function FeatureBox({
    item,
    on,
    fromPlan,
    saving,
    onToggle,
}: {
    item: FeatureEntry;
    on: boolean;
    fromPlan: boolean;
    saving: boolean;
    onToggle: (key: string, on: boolean) => void;
}): ReactElement {
    const id = `feature-${item.key}`;
    return (
        <li className="flex min-h-9 items-center gap-2.5">
            <Checkbox
                id={id}
                checked={on}
                disabled={saving}
                onChange={(e) => {
                    onToggle(item.key, e.target.checked);
                }}
            />
            <label htmlFor={id} className="min-w-0 flex-1 cursor-pointer text-sm text-[hsl(var(--v2-fg))]">
                {item.label}
            </label>
            {on !== fromPlan ? <Badge tone={on ? 'success' : 'warning'}>{on ? 'Added' : 'Off'}</Badge> : null}
        </li>
    );
}
