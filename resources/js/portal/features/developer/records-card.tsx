import React, { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { IconDownload, IconTrash } from '@/components/icons';
import { ActionDialog } from '@/components/developer/ActionDialog';
import { firstError, sendJson, type JsonResult, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { formatCount, formatDay } from './format';
import { isJson, type RecordsSummary } from './records';

/**
 * What the account keeps with the Records add-on: each environment against the cap, last night's count,
 * a full copy as JSON and a full erasure. Both actions ask for the password, and the erasure for the
 * account's name as well.
 */

const EXPORT_URL = '/portal/api/developer/records/export';

/** Fetches the export; a file downloads when it arrives, and a refusal comes back as JSON for run(). */
async function downloadExport(): Promise<JsonResult> {
    const res = await fetch(EXPORT_URL, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (!res.ok) {
        const data: unknown = await res.json().catch(() => ({}));
        return { ok: false, status: res.status, data: isJson(data) ? data : {} };
    }
    const name = /filename="([^"]+)"/.exec(res.headers.get('Content-Disposition') ?? '')?.[1] ?? 'records.json';
    const url = URL.createObjectURL(await res.blob());
    const link = document.createElement('a');
    link.href = url;
    link.download = name;
    link.click();
    URL.revokeObjectURL(url);
    return { ok: true, status: res.status, data: {} };
}

function Stored({
    label,
    value,
    cap,
    t,
    locale,
}: {
    label: string;
    value: number;
    cap: number;
    t: Translate;
    locale: string;
}): React.ReactElement {
    return (
        <div className="rounded-lg border border-border px-4 py-3">
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className="mt-1 text-lg font-semibold text-foreground tabular-nums">
                {formatCount(value, locale)}{' '}
                <span className="text-sm font-normal text-muted-foreground">
                    {t('records.of', { cap: formatCount(cap, locale) })}
                </span>
            </p>
        </div>
    );
}

/** Erases both environments once the account's name is typed; asks for the password first when it needs to. */
function EraseDialog({
    run,
    t,
    tenantName,
    open,
    onClose,
    onErased,
}: {
    run: Run;
    t: Translate;
    tenantName: string;
    open: boolean;
    onClose: () => void;
    onErased: () => void;
}): React.ReactElement {
    const [typed, setTyped] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const close = (): void => {
        setTyped('');
        setError(null);
        onClose();
    };

    const erase = async (): Promise<void> => {
        if (typed !== tenantName) {
            setError(t('records.erase.mismatch', { name: tenantName }));
            return;
        }
        setBusy(true);
        setError(null);
        const result = await run(() =>
            sendJson(`/portal/api/developer/records?confirm=${encodeURIComponent(typed)}`, 'DELETE'),
        );
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        setTyped('');
        onErased();
    };

    return (
        <ActionDialog
            open={open}
            title={t('records.erase.title')}
            description={t('records.erase.body')}
            confirmLabel={t('records.deleteAll')}
            cancelLabel={t('common.cancel')}
            destructive
            busy={busy}
            error={error}
            onConfirm={() => void erase()}
            onClose={close}
        >
            <div className="space-y-1.5">
                <Label htmlFor="records-confirm">{t('records.erase.type', { name: tenantName })}</Label>
                <Input
                    id="records-confirm"
                    value={typed}
                    autoComplete="off"
                    onChange={(e) => {
                        setTyped(e.target.value);
                    }}
                />
            </div>
        </ActionDialog>
    );
}

export function RecordsCard({
    run,
    t,
    locale,
    tenantName,
    initial,
}: {
    run: Run;
    t: Translate;
    locale: string;
    tenantName: string;
    initial: RecordsSummary;
}): React.ReactElement {
    const [records, setRecords] = useState(initial);
    const [exporting, setExporting] = useState(false);
    const [erasing, setErasing] = useState(false);
    const reported = records.reported;

    const exportAll = async (): Promise<void> => {
        setExporting(true);
        const result = await run(downloadExport);
        setExporting(false);
        if (result !== null && !result.ok) toast.error(firstError(result.data));
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{t('records.title')}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <p className="text-sm text-muted-foreground">
                    {t('records.body', { cap: formatCount(records.cap, locale) })}
                </p>
                <div className="grid gap-3 sm:grid-cols-2">
                    <Stored label={t('env.live')} value={records.live} cap={records.cap} t={t} locale={locale} />
                    <Stored label={t('env.test')} value={records.test} cap={records.cap} t={t} locale={locale} />
                </div>
                {reported?.count === undefined ? null : (
                    <p className="text-sm text-muted-foreground">
                        {t('records.counted', {
                            day: formatDay(reported.day ?? null, locale),
                            count: formatCount(reported.count, locale),
                            max: formatCount(reported.month_max ?? reported.count, locale),
                        })}
                    </p>
                )}
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" onClick={() => void exportAll()} loading={exporting}>
                        <IconDownload className="mr-1 h-4 w-4" /> {t('records.export')}
                    </Button>
                    <Button
                        variant="outline"
                        className="text-destructive hover:text-destructive"
                        onClick={() => {
                            setErasing(true);
                        }}
                        disabled={records.live + records.test === 0}
                    >
                        <IconTrash className="mr-1 h-4 w-4" /> {t('records.deleteAll')}
                    </Button>
                </div>
            </CardContent>
            <EraseDialog
                run={run}
                t={t}
                tenantName={tenantName}
                open={erasing}
                onClose={() => {
                    setErasing(false);
                }}
                onErased={() => {
                    setRecords({ ...records, live: 0, test: 0 });
                    setErasing(false);
                    toast.success(t('records.erased'));
                }}
            />
        </Card>
    );
}
