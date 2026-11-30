import React, { useMemo, useState } from 'react';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendJson } from '@/components/security/usePasswordConfirm';
import type { User } from '@/types/user';

interface Task {
    slug: string;
    trade: string;
    action: string;
    unit: string;
}

interface Price {
    task: string;
    unit: string;
    quantity: number;
    labor_hours: number;
    crew_size: number;
    hourly_rate: number;
    price_min: number;
    price_max: number;
    steps: string[];
}

const UNITS: Record<string, string> = {
    linear_foot: 'feet',
    sq_ft: 'square feet',
    each: 'units',
    room: 'rooms',
    hour: 'hours',
};

const money = (n: number): string =>
    n.toLocaleString('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });

const labelOf = (task: Task): string => `${task.trade.replace(/[-_]/g, ' ')}: ${task.action.replace(/[-_]/g, ' ')}`;

function Answer({ price }: { price: Price }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    {money(price.price_min)} to {money(price.price_max)}
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <p className="text-muted-foreground">
                    {price.labor_hours.toLocaleString()} hours for a crew of {price.crew_size} at{' '}
                    {money(price.hourly_rate)} an hour.
                </p>
                {price.steps.length > 0 && (
                    <ol className="list-decimal space-y-1 pl-5">
                        {price.steps.map((step) => (
                            <li key={step}>{step}</li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}

function TaskSelect({
    tasks,
    value,
    onChange,
}: {
    tasks: Task[];
    value: string;
    onChange: (slug: string) => void;
}): React.ReactElement {
    return (
        <div className="space-y-2">
            <Label htmlFor="calculator-task">Task</Label>
            <select
                id="calculator-task"
                value={value}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
                className="h-10 w-full rounded-md border bg-background px-3 text-sm capitalize"
            >
                {tasks.map((t) => (
                    <option key={t.slug} value={t.slug}>
                        {labelOf(t)}
                    </option>
                ))}
            </select>
        </div>
    );
}

/** A price for a task from the rates on file and the pro's hourly rate, without a model. */
export default function ContractorCalculator({
    user,
    tasks,
}: {
    user: User | null;
    tasks: Task[];
}): React.ReactElement {
    const [task, setTask] = useState(tasks[0]?.slug ?? '');
    const [quantity, setQuantity] = useState('');
    const [price, setPrice] = useState<Price | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const unit = useMemo(() => UNITS[tasks.find((t) => t.slug === task)?.unit ?? ''] ?? 'units', [task, tasks]);

    const submit = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        const result = await sendJson('/portal/contractor/api/calculator/quote', 'POST', {
            task,
            quantity: Number(quantity),
        });
        setBusy(false);
        if (result.ok) {
            setPrice((result.data as unknown as { data: Price }).data);
        } else {
            setPrice(null);
            setError(firstError(result.data));
        }
    };

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage="contractor-calculator"
            title="Calculator"
            subtitle="A price from your rate and the hours each task takes."
        >
            <div className="grid max-w-3xl gap-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <form onSubmit={(event) => void submit(event)} className="space-y-4">
                    <TaskSelect tasks={tasks} value={task} onChange={setTask} />
                    <div className="space-y-2">
                        <Label htmlFor="calculator-quantity">How many {unit}</Label>
                        <Input
                            id="calculator-quantity"
                            type="number"
                            inputMode="decimal"
                            min="0"
                            step="any"
                            required
                            value={quantity}
                            onChange={(event) => {
                                setQuantity(event.target.value);
                            }}
                        />
                    </div>
                    {error !== null ? (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    ) : null}
                    <Button type="submit" disabled={busy || task === '' || quantity === ''}>
                        {busy ? 'Pricing…' : 'Price it'}
                    </Button>
                </form>
                {price !== null ? <Answer price={price} /> : null}
            </div>
        </PageShell>
    );
}
