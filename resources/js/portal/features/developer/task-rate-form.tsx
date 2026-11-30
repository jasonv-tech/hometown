import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendJson, type Json, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { EnvironmentTabs } from './environment-tabs';
import { useDebounced, useJson } from './use-json';
import { emptyForm, payload, RATE_FIELDS, type RateForm, type Task, type TaskRate } from './task-rates';
import type { Environment } from './types';

const readTasks = (body: Json): Task[] => (Array.isArray(body['data']) ? (body['data'] as Task[]) : []);

/** Tasks matching what was typed, once typing pauses. */
function useTaskSearch(term: string): Task[] {
    const settled = useDebounced(term.trim(), 250);
    return (
        useJson(settled.length < 2 ? null : `/portal/api/developer/tasks?q=${encodeURIComponent(settled)}`, readTasks)
            .data ?? []
    );
}

function TaskPicker({ t, onPick }: { t: Translate; onPick: (task: Task) => void }): React.ReactElement {
    const [term, setTerm] = useState('');
    const found = useTaskSearch(term);

    return (
        <div className="space-y-1.5">
            <Label htmlFor="task-search">{t('billing.rates.search')}</Label>
            <Input
                id="task-search"
                value={term}
                onChange={(e) => {
                    setTerm(e.target.value);
                }}
                placeholder={t('billing.rates.searchPlaceholder')}
            />
            {found.length === 0 ? null : (
                <ul className="max-h-56 overflow-auto rounded-md border border-border">
                    {found.map((f) => (
                        <li key={f.slug}>
                            <button
                                type="button"
                                onClick={() => {
                                    onPick(f);
                                }}
                                className="w-full px-3 py-2 text-left text-sm hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                            >
                                <span className="font-mono text-xs text-foreground">{f.slug}</span>
                                <span className="ml-2 text-xs text-muted-foreground">
                                    {t('billing.rates.per', { unit: f.unit.replaceAll('_', ' ') })}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

function RateFields({
    t,
    task,
    form,
    onChange,
}: {
    t: Translate;
    task: Task;
    form: RateForm;
    onChange: (form: RateForm) => void;
}): React.ReactElement {
    return (
        <div className="grid gap-3 sm:grid-cols-2">
            {RATE_FIELDS.map((field) => (
                <div key={field} className="space-y-1.5">
                    <Label htmlFor={`rate-${field}`}>{t(`billing.rates.field.${field}`)}</Label>
                    <Input
                        id={`rate-${field}`}
                        inputMode="decimal"
                        value={form[field]}
                        onChange={(e) => {
                            onChange({ ...form, [field]: e.target.value });
                        }}
                        placeholder={field === 'hourly_rate' ? String(task.typical_hourly ?? '') : String(task[field])}
                    />
                </div>
            ))}
        </div>
    );
}

/** Pick a task Hometown prices, then set the account's rate, hours, or both; blank keeps Hometown's value. */
export function TaskRateForm({
    run,
    t,
    onSaved,
}: {
    run: Run;
    t: Translate;
    onSaved: (rows: TaskRate[]) => void;
}): React.ReactElement {
    const [environment, setEnvironment] = useState<Environment>('live');
    const [task, setTask] = useState<Task | null>(null);
    const [form, setForm] = useState<RateForm>(emptyForm);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const save = async (picked: Task): Promise<void> => {
        setBusy(true);
        setError(null);
        const result = await run(() =>
            sendJson('/portal/api/developer/task-rates', 'PUT', { environment, task: picked.slug, ...payload(form) }),
        );
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        onSaved(result.data['taskRates'] as TaskRate[]);
        setTask(null);
        setForm(emptyForm);
    };

    return (
        <div className="space-y-4">
            <EnvironmentTabs value={environment} onChange={setEnvironment} t={t} />
            {task === null ? (
                <TaskPicker t={t} onPick={setTask} />
            ) : (
                <div className="space-y-3">
                    <div className="flex items-center justify-between rounded-md bg-muted/50 px-3 py-2">
                        <span className="font-mono text-xs text-foreground">{task.slug}</span>
                        <Button
                            size="sm"
                            variant="ghost"
                            onClick={() => {
                                setTask(null);
                            }}
                        >
                            {t('billing.rates.change')}
                        </Button>
                    </div>
                    <RateFields t={t} task={task} form={form} onChange={setForm} />
                    <p className="text-xs text-muted-foreground">{t('billing.rates.blank')}</p>
                    {error === null ? null : (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <Button onClick={() => void save(task)} loading={busy}>
                        {t('common.save')}
                    </Button>
                </div>
            )}
        </div>
    );
}
