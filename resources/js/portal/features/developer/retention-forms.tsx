import React, { useState } from 'react';
import { toast } from 'sonner';
import { ActionDialog } from '@/components/developer/ActionDialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';

interface RetentionState {
    days: string;
    setDays: (days: string) => void;
    saved: number;
    confirming: boolean;
    setConfirming: (on: boolean) => void;
    busy: boolean;
    error: string | null;
    save: (confirmZero: boolean) => Promise<void>;
}

function useRetention(run: Run, t: Translate, initial: number, maxDays: number): RetentionState {
    const [days, setDays] = useState(String(initial));
    const [saved, setSaved] = useState(initial);
    const [confirming, setConfirming] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const save = async (confirmZero: boolean): Promise<void> => {
        const value = Number(days);
        if (!Number.isInteger(value) || value < 0 || value > maxDays) {
            setError(t('retention.range', { max: maxDays }));
            return;
        }
        if (value === 0 && !confirmZero) {
            setConfirming(true);
            return;
        }
        setBusy(true);
        setError(null);
        const result = await run(() =>
            sendJson('/portal/api/developer/retention', 'PATCH', { retention_days: value, confirm_zero: confirmZero }),
        );
        setBusy(false);
        setConfirming(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        setSaved(value);
        toast.success(t('retention.saved'));
    };

    return { days, setDays, saved, confirming, setConfirming, busy, error, save };
}

/** How many days request bodies are kept; 0 asks twice, because it deletes what is kept now. */
export function RetentionForm({
    run,
    t,
    initial,
    maxDays,
}: {
    run: Run;
    t: Translate;
    initial: number;
    maxDays: number;
}): React.ReactElement {
    const r = useRetention(run, t, initial, maxDays);

    return (
        <form
            className="flex flex-wrap items-end gap-3"
            onSubmit={(e) => {
                e.preventDefault();
                void r.save(false);
            }}
        >
            <div className="space-y-1.5">
                <Label htmlFor="retention-days">{t('retention.days')}</Label>
                <Input
                    id="retention-days"
                    type="number"
                    min={0}
                    max={maxDays}
                    value={r.days}
                    onChange={(e) => {
                        r.setDays(e.target.value);
                    }}
                    className="w-28"
                />
            </div>
            <Button type="submit" loading={r.busy} disabled={Number(r.days) === r.saved}>
                {t('common.save')}
            </Button>
            {r.error === null ? null : (
                <p role="alert" className="w-full text-sm text-destructive">
                    {r.error}
                </p>
            )}
            <ActionDialog
                open={r.confirming}
                title={t('retention.zero.title')}
                description={t('retention.zero.body')}
                confirmLabel={t('retention.zero.confirm')}
                cancelLabel={t('common.cancel')}
                destructive
                busy={r.busy}
                error={null}
                onConfirm={() => void r.save(true)}
                onClose={() => {
                    r.setConfirming(false);
                }}
            />
        </form>
    );
}

/** Erases one estimate, found by its id or by the request_id that made it, with its follow-ups. */
export function DeleteEstimateForm({ run, t }: { run: Run; t: Translate }): React.ReactElement {
    const [id, setId] = useState('');
    const [confirming, setConfirming] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const erase = async (): Promise<void> => {
        setBusy(true);
        setError(null);
        const result = await run(() =>
            sendJson(`/portal/api/developer/estimates/${encodeURIComponent(id.trim())}`, 'DELETE'),
        );
        setBusy(false);
        setConfirming(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        setId('');
        toast.success(t('retention.deleted', { count: Number(result.data['deleted']) }));
    };

    return (
        <form
            className="flex flex-wrap items-end gap-3"
            onSubmit={(e) => {
                e.preventDefault();
                if (id.trim() !== '') setConfirming(true);
            }}
        >
            <div className="w-full max-w-md min-w-0 space-y-1.5">
                <Label htmlFor="estimate-id">{t('retention.estimate')}</Label>
                <Input
                    id="estimate-id"
                    value={id}
                    onChange={(e) => {
                        setId(e.target.value);
                    }}
                    placeholder="est_01J… / req_01J…"
                    className="font-mono text-xs"
                />
            </div>
            <Button
                type="submit"
                variant="outline"
                className="text-destructive hover:text-destructive"
                disabled={id.trim() === ''}
            >
                {t('retention.delete')}
            </Button>
            {error === null ? null : (
                <p role="alert" className="w-full text-sm text-destructive">
                    {error}
                </p>
            )}
            <ActionDialog
                open={confirming}
                title={t('retention.deleteTitle')}
                description={t('retention.deleteBody')}
                confirmLabel={t('retention.delete')}
                cancelLabel={t('common.cancel')}
                destructive
                busy={busy}
                error={null}
                onConfirm={() => void erase()}
                onClose={() => {
                    setConfirming(false);
                }}
            />
        </form>
    );
}
