import { useState, type ReactElement } from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { FeatureBoxes } from './FeatureBoxes';
import { PLAN_LABELS, type Checklist, type PlanKey } from './types';

/**
 * The plan the team gives this pro and every panel and app feature, checked as the account has them now. A box
 * saves as it is clicked: unchecking one the plan brings switches it off, checking one it lacks adds it, and putting
 * a box back where the plan has it removes the switch.
 */
export function FeaturesCard({ contractorId, checklist }: { contractorId: number; checklist: Checklist }): ReactElement {
    const [saving, setSaving] = useState<string | null>(null);
    // The box shows the click at once; the page's answer replaces it, and a refusal puts it back.
    const [pending, setPending] = useState<Record<string, boolean>>({});
    const items = new Map(checklist.groups.flatMap((g) => g.items.map((item) => [item.key, item] as const)));
    const base = `/dashboard/v2/contractors/${String(contractorId)}`;

    const toggle = (key: string, on: boolean): void => {
        const inPlan = items.get(key)?.in_plan ?? false;
        const state = on === inPlan ? 'plan' : on ? 'on' : 'off';
        setSaving(key);
        setPending((p) => ({ ...p, [key]: on }));
        const settle = (): void => {
            setSaving(null);
            setPending(({ [key]: _done, ...rest }) => rest);
        };
        router.post(
            `${base}/features`,
            { feature: key, state },
            {
                preserveScroll: true,
                onFinish: settle,
                onError: () => {
                    toast.error('That change did not save. Try again.');
                },
            },
        );
    };

    return (
        <Card className="mt-6">
            <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <CardTitle>Plan and features</CardTitle>
                    <CardDescription>
                        Checked as this account has them now. Each box saves as you click it.
                    </CardDescription>
                </div>
                <SegmentedControl<PlanKey>
                    aria-label="Plan the team gives"
                    value={checklist.plan}
                    options={checklist.plans.map((plan) => ({ value: plan, label: PLAN_LABELS[plan] }))}
                    onChange={(plan) => {
                        router.post(`${base}/plan`, { plan }, { preserveScroll: true });
                    }}
                />
            </CardHeader>
            <CardContent>
                <FeatureBoxes
                    groups={checklist.groups}
                    isOn={(key) => pending[key] ?? items.get(key)?.on ?? false}
                    inPlan={(key) => items.get(key)?.in_plan ?? false}
                    onToggle={toggle}
                    saving={saving}
                />
            </CardContent>
        </Card>
    );
}
