import type { FormEvent, ReactElement } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { TextField } from '@/admin/patterns/text-field';
import { FeatureBoxes } from '@/admin/features/contractor-features/FeatureBoxes';
import { PLAN_LABELS, type FeatureGroup, type PlanKey } from '@/admin/features/contractor-features/types';

interface Props {
    groups: FeatureGroup[];
    plans: PlanKey[];
    /** What each plan turns on, for the boxes to follow the plan picked. */
    by_plan: Record<PlanKey, string[]>;
}

interface NewContractor {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    business_name: string;
    plan: PlanKey;
    /** Boxes the plan checks that this account starts without. */
    off: string[];
    /** Boxes the plan leaves out that this account starts with. */
    on: string[];
}

const toggled = (list: string[], key: string, keep: boolean): string[] =>
    keep ? [...new Set([...list, key])] : list.filter((k) => k !== key);

/** A new pro signed up by the team: the owner, the business, the plan, and the boxes checked as the plan has them. */
export default function NewContractor({ groups, plans, by_plan }: Props): ReactElement {
    const form = useForm<NewContractor>({
        first_name: '',
        last_name: '',
        email: '',
        phone: '',
        business_name: '',
        plan: 'free',
        off: [],
        on: [],
    });
    const { data, setData, errors, processing } = form;
    const inPlan = (key: string): boolean => by_plan[data.plan].includes(key);
    const isOn = (key: string): boolean => (inPlan(key) ? !data.off.includes(key) : data.on.includes(key));

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        // Only the switches that differ from the plan picked go: one left from another plan means nothing now.
        form.transform((values) => ({
            ...values,
            off: values.off.filter(inPlan),
            on: values.on.filter((key) => !inPlan(key)),
        }));
        form.post('/dashboard/v2/contractors', {
            onError: () => toast.error('Review the fields and try again'),
        });
    };

    const field = (key: 'first_name' | 'last_name' | 'email' | 'phone' | 'business_name') => ({
        id: key,
        value: data[key],
        error: errors[key],
        onChange: (value: string) => {
            setData(key, value);
        },
    });

    return (
        <>
            <Head title="Add a contractor" />
            <Shell
                breadcrumbs={[{ label: 'Contractors', href: '/dashboard/v2/contractors' }, { label: 'Add a contractor' }]}
                title="Add a contractor"
            >
                <form onSubmit={submit} className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Owner and business</CardTitle>
                            <CardDescription>
                                We email the owner a link to set a password. Approving the business stays its own step.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <TextField {...field('first_name')} label="First name" required autoComplete="off" />
                            <TextField {...field('last_name')} label="Last name" required autoComplete="off" />
                            <TextField {...field('email')} label="Email" type="email" required autoComplete="off" />
                            <TextField {...field('phone')} label="Phone" type="tel" placeholder="(555) 123-4567" />
                            <TextField
                                {...field('business_name')}
                                label="Business name"
                                required
                                className="md:col-span-2"
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <CardTitle>Plan and features</CardTitle>
                                <CardDescription>
                                    The boxes follow the plan. Uncheck what this business should not see; check what
                                    it should have beyond its plan.
                                </CardDescription>
                            </div>
                            <SegmentedControl<PlanKey>
                                aria-label="Plan"
                                value={data.plan}
                                options={plans.map((plan) => ({ value: plan, label: PLAN_LABELS[plan] }))}
                                onChange={(plan) => {
                                    setData('plan', plan);
                                }}
                            />
                        </CardHeader>
                        <CardContent>
                            <FeatureBoxes
                                groups={groups}
                                isOn={isOn}
                                inPlan={inPlan}
                                onToggle={(key, on) => {
                                    if (inPlan(key)) setData('off', toggled(data.off, key, !on));
                                    else setData('on', toggled(data.on, key, on));
                                }}
                            />
                        </CardContent>
                    </Card>

                    <div className="flex justify-end gap-3">
                        <Button variant="outline" asChild>
                            <Link href="/dashboard/v2/contractors">Cancel</Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Adding…' : 'Add contractor'}
                        </Button>
                    </div>
                </form>
            </Shell>
        </>
    );
}
